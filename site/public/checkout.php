<?php
/**
 * Создание заказа + запуск платежа.
 * POST из формы на index.php.
 */

declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    redirect('index.php');
}

if (!csrf_check()) {
    flash('error', 'Форма отправлена с устаревшей страницы. Повторите попытку.');
    redirect('index.php');
}

$spotId   = (int)($_POST['spot_id'] ?? 0);
$tariff   = (string)($_POST['tariff_code'] ?? '');
$plateRaw = (string)($_POST['plate_number'] ?? '');

// --- Валидация -------------------------------------------------------------
if ($spotId <= 0) {
    flash('error', 'Выберите парковочное место.');
    redirect('index.php');
}

// Без БД заказ создать нельзя — сообщаем понятно, а не отдаём 500.
try {
    Db::conn();
} catch (RuntimeException $e) {
    error_log('[parking] checkout: ' . $e->getMessage());
    flash('error', 'Сервис временно недоступен. Попробуйте позже.');
    redirect('index.php');
}

if (Repository::spot($spotId) === null) {
    flash('error', 'Такого парковочного места нет.');
    redirect('index.php');
}

$tariffRow = Repository::tariff($tariff);
if ($tariffRow === null) {
    flash('error', 'Выберите время стоянки.');
    redirect('index.php');
}

$plate = normalize_plate($plateRaw);
if ($plate === null) {
    flash('error', 'Неверный номер автомобиля. Пример: А123ВС777');
    redirect('index.php');
}

// --- Заказ -----------------------------------------------------------------
$result = Repository::createOrder($spotId, $tariff, $plate);

if (!$result['ok']) {
    $_SESSION['form'] = [
        'spot_id'      => $spotId,
        'tariff_code'  => $tariff,
        'plate_number' => $plateRaw,
    ];

    $message = $result['error'];
    if (!empty($result['busy_until'])) {
        $message .= ' Занято до ' . dt($result['busy_until']) . '.';
    }

    flash('error', $message);
    redirect('index.php');
}

$order = $result['order'];

// --- Платёж ----------------------------------------------------------------
try {
    $gateway = Payments::make();
    $payment = $gateway->create($order);
} catch (Throwable $e) {
    error_log('[parking] gateway error: ' . $e->getMessage());
    $payment = ['ok' => false, 'error' => 'Платёжный сервис недоступен'];
}

if (!$payment['ok']) {
    Repository::markStatus((string)$order['public_id'], 'failed');
    flash('error', $payment['error'] ?? 'Не удалось создать платёж.');
    redirect('index.php');
}

Repository::attachPayment(
    (int)$order['id'],
    $gateway->key(),
    (string)$payment['payment_id'],
    (string)$payment['url']
);

redirect('pay.php?order=' . urlencode((string)$order['public_id']));
