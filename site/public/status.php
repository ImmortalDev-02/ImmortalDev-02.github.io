<?php
/**
 * Статус заказа: оплата, интервал бронирования, номер машины.
 */

declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

$publicId = (string)($_GET['order'] ?? '');

try {
    Db::conn();
    $order = $publicId !== '' ? Repository::orderByPublicId($publicId) : null;
} catch (RuntimeException $e) {
    error_log('[parking] status: ' . $e->getMessage());
    flash('error', 'Сервис временно недоступен. Попробуйте позже.');
    redirect('index.php');
}

if ($order === null) {
    flash('error', 'Заказ не найден.');
    redirect('index.php');
}

$pageTitle = 'Заказ ' . $order['public_id'];
$bodyClass = 'page-status';
$flash = flash_pull();

require APP_ROOT . '/app/views/layout_head.php';
require APP_ROOT . '/app/views/status.php';
require APP_ROOT . '/app/views/layout_foot.php';
