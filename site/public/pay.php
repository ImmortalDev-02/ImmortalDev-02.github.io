<?php
/**
 * Страница ожидания оплаты: детали заказа и кнопка перехода в платёжный шлюз.
 * В демо-режиме ведёт на встроенную страницу подтверждения.
 */

declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

$publicId = (string)($_GET['order'] ?? '');

try {
    Db::conn();
    $order = $publicId !== '' ? Repository::orderByPublicId($publicId) : null;
} catch (RuntimeException $e) {
    error_log('[parking] pay: ' . $e->getMessage());
    flash('error', 'Сервис временно недоступен. Попробуйте позже.');
    redirect('index.php');
}

if ($order === null) {
    flash('error', 'Заказ не найден.');
    redirect('index.php');
}

if ($order['status'] === 'paid') {
    redirect('status.php?order=' . urlencode($publicId));
}

$provider = Payments::make();

$pageTitle = 'Оплата заказа';
$bodyClass = 'page-pay';

require APP_ROOT . '/app/views/layout_head.php';
require APP_ROOT . '/app/views/pay.php';
require APP_ROOT . '/app/views/layout_foot.php';
