<?php
/**
 * Вспомогательные функции: экранирование, ссылки, CSRF, флеш-сообщения.
 */

declare(strict_types=1);

/** Экранирование для HTML. */
function e(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Базовый адрес сайта без завершающего слэша. */
function base_url(): string
{
    $configured = rtrim((string)Config::value('app.base_url', ''), '/');
    if ($configured !== '') {
        return $configured;
    }

    $scheme = is_https() ? 'https' : 'http';
    return $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
}

function url(string $path = '/'): string
{
    return base_url() . '/' . ltrim($path, '/');
}

function redirect(string $path): never
{
    header('Location: ' . (preg_match('~^https?://~i', $path) ? $path : url($path)));
    exit;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check(): bool
{
    $token = $_POST['csrf'] ?? '';
    return is_string($token) && $token !== '' && hash_equals(csrf_token(), $token);
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

/** @return list<array{type:string,message:string}> */
function flash_pull(): array
{
    $items = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return is_array($items) ? $items : [];
}

function money(float|string $amount): string
{
    return number_format((float)$amount, 2, ',', ' ') . ' ₽';
}

/** Нормализация госномера: верхний регистр, латинские омоглифы, без пробелов. */
function normalize_plate(string $raw): ?string
{
    $plate = preg_replace('/[^A-Za-zА-Яа-яЁё0-9]/u', '', $raw) ?? '';

    // Кириллица, которая встречается на реальных номерах, -> латиница.
    // Заменяем и строчные, и заглавные: так не нужен mbstring.
    $plate = strtr($plate, [
        'а' => 'A', 'в' => 'B', 'е' => 'E', 'к' => 'K', 'м' => 'M',
        'н' => 'H', 'о' => 'O', 'р' => 'P', 'с' => 'C', 'т' => 'T',
        'у' => 'Y', 'х' => 'X',
        'А' => 'A', 'В' => 'B', 'Е' => 'E', 'К' => 'K', 'М' => 'M',
        'Н' => 'H', 'О' => 'O', 'Р' => 'P', 'С' => 'C', 'Т' => 'T',
        'У' => 'Y', 'Х' => 'X',
    ]);

    $plate = strtoupper($plate);

    if (!preg_match('/^[ABEKMHOPCTYX]\d{3}[ABEKMHOPCTYX]{2}\d{2,3}$/', $plate)) {
        return null;
    }

    return $plate;
}

function uuid4(): string
{
    $data = random_bytes(16);
    $data[6] = chr((ord($data[6]) & 0x0f) | 0x40);
    $data[8] = chr((ord($data[8]) & 0x3f) | 0x80);
    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
}

function json_response(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function is_https(): bool
{
    return !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
}

/** Дата/время в формате «11.12.2026, 14:30». */
function dt(string $sqlDateTime): string
{
    $ts = strtotime($sqlDateTime);
    return $ts ? date('d.m.Y, H:i', $ts) : $sqlDateTime;
}

/**
 * MySQL DATETIME -> ISO-8601 со смещением таймзоны («2026-12-11T14:30:00+03:00»).
 * Нужно для JS: браузер парсит такую строку корректно в любой часовой зоне.
 * Строка трактуется как время таймзоны приложения.
 */
function sql_to_iso(string $sqlDateTime): string
{
    try {
        $tz = new DateTimeZone((string)Config::value('app.timezone', 'Europe/Moscow'));
        return (new DateTimeImmutable($sqlDateTime, $tz))->format('c');
    } catch (Exception) {
        return $sqlDateTime;
    }
}

/** Длительность тарифа в человекочитаемом виде. */
function duration_label(int $minutes): string
{
    return match (true) {
        $minutes < 60         => $minutes . ' мин',
        $minutes === 60       => '1 час',
        $minutes === 1440     => '1 сутки',
        $minutes === 10080    => '1 неделя',
        $minutes === 43200    => '30 дней',
        $minutes % 1440 === 0 => intdiv($minutes, 1440) . ' дн.',
        $minutes % 60 === 0   => intdiv($minutes, 60) . ' ч',
        default               => $minutes . ' мин',
    };
}

/** Метка статуса заказа для интерфейса. */
function status_label(string $status): string
{
    return match ($status) {
        'pending'  => 'Ожидает оплаты',
        'paid'     => 'Оплачен',
        'canceled' => 'Отменён',
        'failed'   => 'Ошибка оплаты',
        'expired'  => 'Истёк срок оплаты',
        default    => $status,
    };
}
