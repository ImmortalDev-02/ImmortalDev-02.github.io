<?php
/**
 * Конфигурация приложения.
 *
 * Значения можно переопределить переменными окружения (удобно для хостинга)
 * или файлом config.local.php, который возвращает массив с теми же ключами.
 */

declare(strict_types=1);

$env = static function (string $key, ?string $default = null): ?string {
    $value = getenv($key);
    return ($value === false || $value === '') ? $default : $value;
};

return [
    'app' => [
        'name'      => 'Оплата парковочного места',
        // Базовый адрес сайта без завершающего слэша.
        // Например: https://parking.example.ru
        'base_url'  => $env('APP_URL', 'http://localhost'),
        'timezone'  => 'Europe/Moscow',
        'currency'  => 'RUB',
        // Сколько минут неоплаченный заказ удерживает место.
        'hold_minutes' => 15,
        // Секрет для проверки подписи вебхуков (сгенерируйте случайный).
        'webhook_secret' => $env('WEBHOOK_SECRET', 'change-me-webhook-secret'),
    ],

    'db' => [
        'host'    => $env('DB_HOST', '127.0.0.1'),
        'port'    => (int)$env('DB_PORT', '3306'),
        'name'    => $env('DB_NAME', 'parking'),
        'user'    => $env('DB_USER', 'root'),
        'pass'    => $env('DB_PASS', ''),
        'charset' => 'utf8mb4',
    ],

    'payments' => [
        // demo  — эмуляция оплаты (для разработки, работает без ключей)
        // sbp   — СБП через API банка-эквайера (универсальный HTTP-шлюз)
        'provider' => $env('PAYMENT_PROVIDER', 'demo'),

        'sbp' => [
            // Адрес API эквайера, например https://api.yookassa.ru/v3/payments
            'endpoint'   => $env('SBP_ENDPOINT', 'https://api.yookassa.ru/v3/payments'),
            // Для ЮKassa это shopId:secretKey, для других банков — токен.
            'login'      => $env('SBP_LOGIN', ''),
            'password'   => $env('SBP_PASSWORD', ''),
            'merchant_id'=> $env('SBP_MERCHANT_ID', ''),
            // Какую сумму списывать сразу: true — полную сумму.
            'capture'    => true,
            // Код НДС для чеков (1 — без НДС).
            'vat_code'   => 1,
        ],
    ],
];
