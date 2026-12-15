<?php
/**
 * Доступ к данным: места, тарифы, заказы.
 *
 * createOrder() — критичная точка: проверка пересечения интервалов и вставка
 * выполняются в одной транзакции под блокировкой строки места (SELECT ... FOR
 * UPDATE). Пока транзакция не завершена, конкурентный запрос ждёт на этой
 * строке, поэтому два заказа на один интервал создать нельзя.
 */

declare(strict_types=1);

final class Repository
{
    /** @return list<array<string,mixed>> */
    public static function spots(): array
    {
        $sql = 'SELECT id, number, zone
                  FROM spots
                 WHERE is_active = 1
                 ORDER BY zone, CAST(number AS UNSIGNED), number';
        return Db::conn()->query($sql)->fetchAll();
    }

    /** @return list<array<string,mixed>> */
    public static function tariffs(): array
    {
        $sql = 'SELECT code, title, duration_minutes, price
                  FROM tariffs
                 WHERE is_active = 1
                 ORDER BY sort, id';
        return Db::conn()->query($sql)->fetchAll();
    }

    public static function tariff(string $code): ?array
    {
        $stmt = Db::conn()->prepare(
            'SELECT code, title, duration_minutes, price
               FROM tariffs
              WHERE code = ? AND is_active = 1'
        );
        $stmt->execute([$code]);
        return $stmt->fetch() ?: null;
    }

    public static function spot(int $id): ?array
    {
        $stmt = Db::conn()->prepare(
            'SELECT id, number, zone FROM spots WHERE id = ? AND is_active = 1'
        );
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    /**
     * Создаёт заказ, если место свободно на выбранный интервал.
     *
     * @return array{ok:bool, order?:array<string,mixed>, error?:string, busy_until?:string}
     */
    public static function createOrder(int $spotId, string $tariffCode, string $plate): array
    {
        $pdo = Db::conn();
        $hold = (int)Config::value('app.hold_minutes', 15);

        // Начало — текущая минута: интервалы не «плывут» по секундам,
        // а запись легко сравнить в MySQL.
        $start = (new DateTimeImmutable('now'))->setTime((int)date('H'), (int)date('i'), 0);

        try {
            $pdo->beginTransaction();

            // Блокируем место: параллельные попытки становятся в очередь.
            $lock = $pdo->prepare('SELECT id FROM spots WHERE id = ? AND is_active = 1 FOR UPDATE');
            $lock->execute([$spotId]);
            if (!$lock->fetch()) {
                $pdo->rollBack();
                return ['ok' => false, 'error' => 'Парковочное место не найдено или отключено.'];
            }

            $tariff = self::tariff($tariffCode);
            if ($tariff === null) {
                $pdo->rollBack();
                return ['ok' => false, 'error' => 'Тариф не найден.'];
            }

            $end = $start->modify('+' . (int)$tariff['duration_minutes'] . ' minutes');

            // Пересечение интервалов. Pending-заказы старше hold не считаются:
            // они уже не могут быть оплачены и место держат зря.
            $conflict = $pdo->prepare(
                "SELECT end_at
                   FROM orders
                  WHERE spot_id = :spot
                    AND status IN ('paid', 'pending')
                    AND start_at < :end
                    AND end_at > :start
                    AND (status = 'paid' OR created_at > (NOW() - INTERVAL {$hold} MINUTE))
                  ORDER BY end_at DESC
                  LIMIT 1"
            );
            $conflict->bindValue(':spot', $spotId, PDO::PARAM_INT);
            $conflict->bindValue(':start', $start->format('Y-m-d H:i:s'));
            $conflict->bindValue(':end', $end->format('Y-m-d H:i:s'));
            $conflict->execute();
            $busy = $conflict->fetch();

            if ($busy !== false) {
                $pdo->rollBack();
                return [
                    'ok'         => false,
                    'error'      => 'Место уже занято на выбранное время. Выберите другое время или место.',
                    'busy_until' => (string)$busy['end_at'],
                ];
            }

            $insert = $pdo->prepare(
                'INSERT INTO orders
                    (public_id, spot_id, tariff_code, plate_number, start_at, end_at, amount, currency, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $insert->execute([
                uuid4(),
                $spotId,
                $tariffCode,
                $plate,
                $start->format('Y-m-d H:i:s'),
                $end->format('Y-m-d H:i:s'),
                $tariff['price'],
                (string)Config::value('app.currency', 'RUB'),
                'pending',
            ]);

            $orderId = (int)$pdo->lastInsertId();
            $pdo->commit();

            return ['ok' => true, 'order' => self::order($orderId)];
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public static function order(int $id): ?array
    {
        $stmt = Db::conn()->prepare(self::orderSelect() . ' WHERE o.id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public static function orderByPublicId(string $publicId): ?array
    {
        $stmt = Db::conn()->prepare(self::orderSelect() . ' WHERE o.public_id = ?');
        $stmt->execute([$publicId]);
        return $stmt->fetch() ?: null;
    }

    private static function orderSelect(): string
    {
        return 'SELECT o.*, s.number AS spot_number, s.zone AS spot_zone, t.title AS tariff_title
                  FROM orders o
                  JOIN spots s   ON s.id = o.spot_id
                  JOIN tariffs t ON t.code = o.tariff_code';
    }

    public static function attachPayment(int $orderId, string $provider, string $paymentId, ?string $paymentUrl): void
    {
        $stmt = Db::conn()->prepare(
            'UPDATE orders SET payment_provider = ?, payment_id = ?, payment_url = ? WHERE id = ?'
        );
        $stmt->execute([$provider, $paymentId, $paymentUrl, $orderId]);
    }

    /**
     * Помечает заказ оплаченным. Идемпотентно: повторный вебхук ничего не меняет.
     */
    public static function markPaid(string $publicId): bool
    {
        $stmt = Db::conn()->prepare(
            "UPDATE orders SET status = 'paid', paid_at = NOW()
              WHERE public_id = ? AND status = 'pending'"
        );
        $stmt->execute([$publicId]);
        return $stmt->rowCount() > 0;
    }

    public static function markStatus(string $publicId, string $status): bool
    {
        $allowed = ['pending', 'paid', 'canceled', 'failed', 'expired'];
        if (!in_array($status, $allowed, true)) {
            return false;
        }
        $stmt = Db::conn()->prepare('UPDATE orders SET status = ? WHERE public_id = ?');
        $stmt->execute([$status, $publicId]);
        return $stmt->rowCount() > 0;
    }

    /**
     * Занятые интервалы по местам — для подсказок в интерфейсе.
     *
     * @return array<int, list<array{start_at:string,end_at:string}>>
     */
    public static function busySpots(): array
    {
        $hold = (int)Config::value('app.hold_minutes', 15);

        $sql = "SELECT spot_id, start_at, end_at
                  FROM orders
                 WHERE status IN ('paid', 'pending')
                   AND end_at > NOW()
                   AND (status = 'paid' OR created_at > (NOW() - INTERVAL {$hold} MINUTE))
                 ORDER BY start_at";

        $result = [];
        foreach (Db::conn()->query($sql)->fetchAll() as $row) {
            $result[(int)$row['spot_id']][] = [
                'start_at' => (string)$row['start_at'],
                'end_at'   => (string)$row['end_at'],
            ];
        }
        return $result;
    }

    public static function logEvent(?int $orderId, string $provider, string $type, string $payload): void
    {
        $stmt = Db::conn()->prepare(
            'INSERT INTO payment_events (order_id, provider, event_type, payload) VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([$orderId, $provider, $type, $payload]);
    }

    public static function freeSpotsNow(): int
    {
        $hold = (int)Config::value('app.hold_minutes', 15);

        $sql = "SELECT COUNT(*) FROM spots s
                 WHERE s.is_active = 1
                   AND NOT EXISTS (
                       SELECT 1 FROM orders o
                        WHERE o.spot_id = s.id
                          AND o.status IN ('paid', 'pending')
                          AND o.start_at <= NOW()
                          AND o.end_at > NOW()
                          AND (o.status = 'paid' OR o.created_at > (NOW() - INTERVAL {$hold} MINUTE))
                   )";
        return (int)Db::conn()->query($sql)->fetchColumn();
    }
}
