<?php
/**
 * Колбэк платёжного шлюза (СБП).
 *
 * URL в кабинете банка: https://ваш-адрес/webhook.php, метод POST, JSON.
 *
 * Ответ всегда 200 {"ok":true} — иначе банк считает уведомление недоставленным
 * и повторяет его. Статус заказа меняется только по данным из уведомления и
 * только для заказов в состоянии pending, поэтому повторные колбэки безопасны.
 */

declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

$raw     = file_get_contents('php://input') ?: '';
$payload = json_decode($raw, true);

if (!is_array($payload)) {
    parse_str($raw, $parsed);
    $payload = is_array($parsed) ? $parsed : [];
}

$publicId = (string)($payload['metadata']['order_id'] ?? $payload['order_id'] ?? $payload['id'] ?? '');

// Без БД колбэк не может ни подтвердить, ни отклонить платёж: возвращаем 503,
// чтобы банк повторил уведомление позже, а не считал его доставленным.
try {
    Db::conn();
} catch (RuntimeException $e) {
    error_log('[parking] webhook: ' . $e->getMessage());
    json_response(['ok' => false, 'error' => 'database unavailable'], 503);
}

$order = $publicId !== '' ? Repository::orderByPublicId($publicId) : null;

Repository::logEvent($order ? (int)$order['id'] : null, 'sbp', 'webhook', $raw);

if ($order === null) {
    json_response(['ok' => true, 'note' => 'order not found']);
}

$status = (string)($payload['status'] ?? $payload['status_info']['status'] ?? '');

$map = [
    'succeeded' => 'paid',
    'paid'      => 'paid',
    'canceled'  => 'canceled',
    'cancelled' => 'canceled',
    'failed'    => 'failed',
    'pending'   => 'pending',
];

$localStatus = $map[$status] ?? null;

if ($localStatus === 'paid') {
    Repository::markPaid($publicId);
} elseif ($localStatus !== null && $order['status'] === 'pending') {
    Repository::markStatus($publicId, $localStatus);
}

json_response(['ok' => true]);
