<?php
/**
 * Страница подтверждения оплаты в демо-режиме.
 * GET из demo-pay.php, возвращает пользователя на status.php.
 */

declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

if ((string)Config::value('payments.provider', 'demo') !== 'demo') {
    redirect('index.php');
}

$publicId = (string)($_GET['order'] ?? '');
$token    = (string)($_GET['t'] ?? '');

$gateway = new DemoGateway();
$result  = $gateway->confirm(['order' => $publicId, 't' => $token]);

if (!$result['ok']) {
    flash('error', 'Ссылка оплаты недействительна или устарела.');
    redirect('index.php');
}

$order = Repository::orderByPublicId($publicId);
if ($order === null) {
    flash('error', 'Заказ не найден.');
    redirect('index.php');
}

Repository::markPaid($publicId);
Repository::logEvent((int)$order['id'], 'demo', 'paid', json_encode(['demo' => true]));

flash('success', 'Оплата прошла успешно.');
redirect('status.php?order=' . urlencode($publicId));
