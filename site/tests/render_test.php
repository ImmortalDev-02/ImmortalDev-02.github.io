<?php
/**
 * Демонстрационный скрипт проверки логики без Apache и MySQL.
 *
 * Запуск:  php tests/render_test.php
 *
 * Проверяет рендеринг шаблонов, валидацию госномера, подпись демо-платежа
 * и разбор уведомления шлюза.
 */

declare(strict_types=1);

define('APP_ROOT', dirname(__DIR__));

require APP_ROOT . '/app/config.php';
require APP_ROOT . '/app/db.php';
require APP_ROOT . '/app/helpers.php';
require APP_ROOT . '/app/repository.php';
require APP_ROOT . '/app/payments.php';

date_default_timezone_set('Europe/Moscow');
$_SESSION = [];

$checks = [];

// --- Хелперы ---------------------------------------------------------------
$plateCases = [
    'а123вс777'    => 'A123BC777',
    'А123ВС 777'   => 'A123BC777',
    'a123bc777'    => 'A123BC777',
    'х555хх77'     => 'X555XX77',
    'Е777ОР199'    => 'E777OP199',
    'О123МР 99'    => 'O123MP99',
    ''             => null,
    'abc'          => null,
    'A12BC777'     => null,
];

foreach ($plateCases as $input => $expected) {
    $checks['plate: ' . ($input === '' ? '(пусто)' : $input)] = normalize_plate($input) === $expected;
}

$checks['money'] = money(8000) === '8 000,00 ₽';
$checks['dt'] = dt('2026-12-11 14:30:00') === '11.12.2026, 14:30';
$checks['status_label paid'] = status_label('paid') === 'Оплачен';
$checks['status_label pending'] = status_label('pending') === 'Ожидает оплаты';
$checks['sql_to_iso'] = sql_to_iso('2026-12-11 14:30:00') === '2026-12-11T14:30:00+03:00';

// --- Демо-шлюз -------------------------------------------------------------
$gateway = new DemoGateway();
$order = [
    'public_id'    => 'f1c8a1e2-0000-4000-8000-aaaaaaaaaaaa',
    'spot_number'  => '7',
    'spot_zone'    => 'A',
    'plate_number' => 'A123BC777',
    'tariff_title' => 'Сутки',
    'start_at'     => '2026-12-11 14:30:00',
    'end_at'       => '2026-12-12 14:30:00',
    'amount'       => '500.00',
    'status'       => 'pending',
];

$payment = $gateway->create($order);
$checks['demo create'] = $payment['ok'] === true && $payment['url'] !== '';

parse_str((string)parse_url($payment['url'], PHP_URL_QUERY), $query);
$confirm = $gateway->confirm($query);
$checks['demo confirm'] = $confirm['ok'] === true && $confirm['status'] === 'paid';
$checks['demo bad sign'] = $gateway->confirm(['order' => $order['public_id'], 't' => 'deadbeef'])['ok'] === false;
$checks['demo key'] = $gateway->key() === 'demo';

// --- Форма -----------------------------------------------------------------
$spots = [
    ['id' => 1, 'number' => '1',  'zone' => 'A'],
    ['id' => 7, 'number' => '7',  'zone' => 'A'],
    ['id' => 12, 'number' => '12', 'zone' => 'B'],
];

$tariffs = [
    ['code' => 'hour',  'title' => 'Час',    'duration_minutes' => 60,    'price' => '100.00'],
    ['code' => 'day',   'title' => 'Сутки',  'duration_minutes' => 1440,  'price' => '500.00'],
    ['code' => 'week',  'title' => 'Неделя', 'duration_minutes' => 10080, 'price' => '2500.00'],
    ['code' => 'month', 'title' => 'Месяц',  'duration_minutes' => 43200, 'price' => '8000.00'],
];

$busyMap = [
    7 => [['start_at' => '2026-12-11 14:00:00', 'end_at' => '2026-12-11 18:00:00']],
];

$freeNow = 14;
$dbError = null;
$flash = [['type' => 'error', 'message' => 'Место уже занято на выбранное время.']];
$pageTitle = 'Оплата парковочного места';
$bodyClass = 'page-form';

ob_start();
require APP_ROOT . '/app/views/layout_head.php';
require APP_ROOT . '/app/views/form.php';
require APP_ROOT . '/app/views/layout_foot.php';
$html = ob_get_clean();

$checks['form: doctype'] = str_contains($html, '<!DOCTYPE html>');
$checks['form: css'] = str_contains($html, 'assets/style.css');
$checks['form: js'] = str_contains($html, 'assets/app.js');
$checks['form: csrf'] = str_contains($html, 'name="csrf"');
$checks['form: datalist'] = str_contains($html, 'id="spotList"');
$checks['form: action'] = str_contains($html, 'action="checkout.php"');
$checks['form: options'] = substr_count($html, '<option value="') === 7; // 3 места + 4 тарифа
$checks['form: default tariff'] = str_contains($html, 'value="day" selected');
$checks['form: alert'] = str_contains($html, 'alert--error');
$checks['form: no leaks'] = !str_contains($html, 'Warning') && !str_contains($html, 'Notice')
    && !str_contains($html, '<?php');

// PARKING — объект с ключами без кавычек. Значения берём от якоря до строки-
// разделителя, иначе жадный паттерн «съедает» закрывающие скобки.
preg_match('/spots: (\[.*?\]),\n/s', $html, $mSpots);
preg_match('/tariffs: (\{.*?\}),\n/s', $html, $mTariffs);
preg_match('/busy: (\[.*?\]),\n/s', $html, $mBusy);

$spotsDecoded = json_decode($mSpots[1] ?? 'null', true);
$tariffsDecoded = json_decode($mTariffs[1] ?? 'null', true);
$busyDecoded = json_decode($mBusy[1] ?? 'null', true);

$checks['form: parking json'] =
    is_array($spotsDecoded) && count($spotsDecoded) === 3
    && is_array($tariffsDecoded) && count($tariffsDecoded) === 4
    && (float)($tariffsDecoded['day']['price'] ?? 0) === 500.0
    && is_array($busyDecoded)
    && ($busyDecoded[0]['ranges'][0]['start'] ?? '') === '2026-12-11T14:00:00+03:00';

$checks['form: serverNow'] = (bool)preg_match(
    '/serverNow: "\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}\+03:00"/',
    $html
);

// --- Страница статуса ------------------------------------------------------
// Шаблон читает $order, поэтому готовим его прямо в этой переменной.
$order['status'] = 'paid';
$pageTitle = 'Заказ';
$bodyClass = 'page-status';
$flash = [];
ob_start();
require APP_ROOT . '/app/views/layout_head.php';
require APP_ROOT . '/app/views/status.php';
require APP_ROOT . '/app/views/layout_foot.php';
$statusHtml = ob_get_clean();

$checks['status: paid'] = str_contains($statusHtml, 'Оплата прошла успешно');
$checks['status: plate'] = str_contains($statusHtml, 'A123BC777');
$checks['status: amount'] = str_contains($statusHtml, '500,00');
$checks['status: interval'] = str_contains($statusHtml, '11.12.2026, 14:30');

// --- Страница оплаты -------------------------------------------------------
$provider = new DemoGateway();
$order['payment_url'] = $payment['url'];
$pageTitle = 'Оплата заказа';
$bodyClass = 'page-pay';
ob_start();
require APP_ROOT . '/app/views/layout_head.php';
require APP_ROOT . '/app/views/pay.php';
require APP_ROOT . '/app/views/layout_foot.php';
$payHtml = ob_get_clean();

$checks['pay: link'] = str_contains($payHtml, 'demo-pay.php?order=');
$checks['pay: button'] = str_contains($payHtml, 'Оплатить (тестовый режим)');

// --- Итог ------------------------------------------------------------------
$failed = array_keys(array_filter($checks, static fn(bool $ok): bool => !$ok));

foreach ($failed as $name) {
    echo "FAIL  {$name}\n";
}

echo $failed
    ? sprintf("Провалено: %d из %d\n", count($failed), count($checks))
    : sprintf("Все проверки пройдены: %d\n", count($checks));

exit($failed ? 1 : 0);
