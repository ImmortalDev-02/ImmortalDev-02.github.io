<?php
/**
 * Платёжный слой.
 *
 * Интерфейс PaymentGateway: create() создаёт платёж и возвращает ссылку на
 * страницу оплаты, confirm() проверяет колбэк и переводит заказ в paid.
 *
 * Реализации:
 *   DemoGateway — имитация оплаты, работает без внешних сервисов.
 *   SbpGateway  — универсальный HTTP-шлюз для СБП (ЮKassa и совместимые API).
 *
 * Чтобы подключить свой банк, достаточно добавить класс, реализующий
 * PaymentGateway, и указать его в app/config.php -> payments.provider.
 */

declare(strict_types=1);

interface PaymentGateway
{
    /** @return array{ok:bool, payment_id?:string, url?:string, error?:string} */
    public function create(array $order): array;

    /** @return array{ok:bool, status?:string, error?:string} */
    public function confirm(array $payload): array;

    /** Ключ провайдера, который сохраняется в orders.payment_provider. */
    public function key(): string;

    public function name(): string;
}

final class Payments
{
    public static function make(): PaymentGateway
    {
        $provider = (string)Config::value('payments.provider', 'demo');

        return match ($provider) {
            'sbp'   => new SbpGateway(),
            'demo'  => new DemoGateway(),
            default => throw new RuntimeException(
                'Неизвестный платёжный провайдер: ' . $provider
            ),
        };
    }
}

/**
 * Эмуляция оплаты: страница подтверждения без обращения к внешнему сервису.
 * Используется для разработки и демонстрации.
 */
final class DemoGateway implements PaymentGateway
{
    public function key(): string
    {
        return 'demo';
    }

    public function name(): string
    {
        return 'Тестовый режим';
    }

    public function create(array $order): array
    {
        return [
            'ok'         => true,
            'payment_id' => 'demo-' . $order['public_id'],
            'url'        => url('demo-pay.php?order=' . urlencode((string)$order['public_id']) . '&t=' . $this->sign((string)$order['public_id'])),
        ];
    }

    public function confirm(array $payload): array
    {
        $publicId = (string)($payload['order'] ?? $payload['public_id'] ?? '');
        $token    = (string)($payload['t'] ?? '');

        if ($publicId === '' || !hash_equals($this->sign($publicId), $token)) {
            return ['ok' => false, 'error' => 'Некорректная подпись'];
        }

        return ['ok' => true, 'status' => 'paid'];
    }

    /** Подпись заказа тем же секретом, что и вебхуки банка. */
    private function sign(string $publicId): string
    {
        return hash_hmac('sha256', $publicId, (string)Config::value('app.webhook_secret', 'secret'));
    }
}

/**
 * СБП через API банка-эквайера (универсальный вариант для ЮKassa).
 *
 * Требует в app/config.php:
 *   payments.sbp.endpoint — https://api.yookassa.ru/v3/payments
 *   payments.sbp.login    — shopId
 *   payments.sbp.password — секретный ключ
 *
 * Возвращает confirmation_url — страницу, где пользователь отсканирует QR или
 * нажмёт «Открыть в приложении банка». Статус приходит колбэком на webhook.php.
 */
final class SbpGateway implements PaymentGateway
{
    public function key(): string
    {
        return 'sbp';
    }

    public function name(): string
    {
        return 'СБП';
    }

    public function create(array $order): array
    {
        $cfg = Config::get()['payments']['sbp'];

        if (empty($cfg['endpoint']) || empty($cfg['login']) || empty($cfg['password'])) {
            return [
                'ok'    => false,
                'error' => 'Платёжный шлюз не настроен. Заполните payments.sbp в app/config.php.',
            ];
        }

        $amount = number_format((float)$order['amount'], 2, '.', '');

        $body = [
            'amount' => [
                'value'    => $amount,
                'currency' => (string)$order['currency'],
            ],
            'capture'  => (bool)$cfg['capture'],
            'description' => sprintf(
                'Парковка: место %s, %s',
                $order['spot_number'],
                $order['tariff_title']
            ),
            // Публичный ключ заказа — вернём его же в вебхуке.
            'metadata' => ['order_id' => (string)$order['public_id']],
        ];

        // Оплата через СБП: банк показывает QR-код и кнопку «Открыть в приложении».
        if ((bool)($cfg['sbp'] ?? true)) {
            $body['payment_method_data'] = ['type' => 'sbp'];
        }

        $payload = json_encode($body, JSON_UNESCAPED_UNICODE);
        $idempotenceKey = uuid4();

        $response = $this->request(
            (string)$cfg['endpoint'],
            (string)$cfg['login'],
            (string)$cfg['password'],
            (string)$payload,
            $idempotenceKey
        );

        if (!$response['ok']) {
            return ['ok' => false, 'error' => $response['error']];
        }

        $data = json_decode($response['body'], true);
        $confirmationUrl = $data['confirmation']['confirmation_url'] ?? null;

        if (!is_string($confirmationUrl) || $confirmationUrl === '') {
            return ['ok' => false, 'error' => 'Шлюз не вернул ссылку на оплату'];
        }

        return [
            'ok'         => true,
            'payment_id' => (string)($data['id'] ?? ''),
            'url'        => $confirmationUrl,
        ];
    }

    /**
     * Разбор уведомления банка.
     *
     * @param array<string,mixed> $payload
     * @return array{ok:bool, status?:string, error?:string}
     */
    public function confirm(array $payload): array
    {
        $publicId = (string)($payload['metadata']['order_id'] ?? $payload['order_id'] ?? '');
        $status   = (string)($payload['status'] ?? '');

        if ($publicId === '') {
            return ['ok' => false, 'error' => 'В уведомлении нет номера заказа'];
        }

        $map = [
            'succeeded' => 'paid',
            'paid'      => 'paid',
            'canceled'  => 'canceled',
            'pending'   => 'pending',
        ];

        return ['ok' => true, 'status' => $map[$status] ?? 'failed'];
    }

    /** HTTP-запрос с basic-авторизацией и ключом идемпотентности. */
    private function request(string $endpoint, string $login, string $password, string $body, string $key): array
    {
        $headers = [
            'Content-Type: application/json',
            'Authorization: Basic ' . base64_encode($login . ':' . $password),
            'Idempotence-Key: ' . $key,
        ];

        // cURL предпочтителен; на урезанных сборках PHP используем потоки.
        if (function_exists('curl_init')) {
            $ch = curl_init($endpoint);
            curl_setopt_array($ch, [
                CURLOPT_POST           => true,
                CURLOPT_POSTFIELDS     => $body,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT        => 20,
                CURLOPT_HTTPHEADER     => $headers,
            ]);

            $result = curl_exec($ch);
            $error  = curl_error($ch);
            $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($result === false) {
                return ['ok' => false, 'error' => 'Запрос к платёжному шлюзу не выполнен: ' . $error];
            }
        } else {
            $context = stream_context_create([
                'http' => [
                    'method'        => 'POST',
                    'header'        => implode("\r\n", $headers),
                    'content'       => $body,
                    'timeout'       => 20,
                    'ignore_errors' => true,
                ],
            ]);

            $result = @file_get_contents($endpoint, false, $context);
            if ($result === false) {
                return ['ok' => false, 'error' => 'Запрос к платёжному шлюзу не выполнен'];
            }

            $status = 0;
            foreach ($http_response_header ?? [] as $line) {
                if (preg_match('~^HTTP/\S+\s+(\d{3})~', $line, $m)) {
                    $status = (int)$m[1];
                }
            }
        }

        if ($status >= 400) {
            return ['ok' => false, 'error' => 'Шлюз вернул HTTP ' . $status . ': ' . $result];
        }

        return ['ok' => true, 'body' => (string)$result];
    }
}
