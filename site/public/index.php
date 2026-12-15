<?php
/**
 * Главная страница: выбор места, тарифа и номера автомобиля.
 */

declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

$spots   = [];
$tariffs = [];
$busyMap = [];
$freeNow = 0;
$dbError = null;

try {
    $spots   = Repository::spots();
    $tariffs = Repository::tariffs();
    $busyMap = Repository::busySpots();
    $freeNow = Repository::freeSpotsNow();
} catch (RuntimeException $e) {
    // Без БД страница остаётся доступной и объясняет проблему.
    $dbError = 'Нет подключения к базе данных. Проверьте настройки в app/config.php.';
    error_log('[parking] ' . $e->getMessage());
}

$pageTitle = 'Оплата парковочного места';
$bodyClass = 'page-form';
$flash = flash_pull();

require APP_ROOT . '/app/views/layout_head.php';
require APP_ROOT . '/app/views/form.php';
require APP_ROOT . '/app/views/layout_foot.php';
