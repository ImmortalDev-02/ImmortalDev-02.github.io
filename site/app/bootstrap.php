<?php
/**
 * Точка инициализации приложения: автозагрузка, сессия, подключение классов.
 */

declare(strict_types=1);

define('APP_ROOT', dirname(__DIR__));

require APP_ROOT . '/app/config.php';
require APP_ROOT . '/app/db.php';
require APP_ROOT . '/app/helpers.php';
require APP_ROOT . '/app/repository.php';
require APP_ROOT . '/app/payments.php';

date_default_timezone_set((string)Config::value('app.timezone', 'Europe/Moscow'));

error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => is_https(),
    ]);
    session_start();
}

set_exception_handler(static function (Throwable $e): void {
    error_log('[parking] ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());

    http_response_code(500);

    $debug = (bool)Config::value('app.debug', false);
    $message = $debug
        ? $e->getMessage() . "\n\n" . $e->getTraceAsString()
        : 'Внутренняя ошибка сервера. Попробуйте позже.';

    $wantsJson = str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')
        || ($_SERVER['REQUEST_URI'] ?? '') === '/webhook.php';

    if ($wantsJson) {
        json_response(['ok' => false, 'error' => $message], 500);
    }

    require APP_ROOT . '/app/views/error.php';
    exit;
});
