<?php
/**
 * Подключение к MySQL через PDO (одно соединение на запрос).
 */

declare(strict_types=1);

final class Db
{
    private static ?PDO $pdo = null;

    public static function conn(): PDO
    {
        if (self::$pdo instanceof PDO) {
            return self::$pdo;
        }

        $config = Config::get();
        $db = $config['db'];

        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            $db['host'],
            $db['port'],
            $db['name'],
            $db['charset']
        );

        try {
            self::$pdo = new PDO($dsn, $db['user'], $db['pass'], [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
                PDO::ATTR_STRINGIFY_FETCHES  => false,
            ]);
        } catch (PDOException $e) {
            throw new RuntimeException(
                'Нет подключения к MySQL: ' . $e->getMessage()
                . '. Проверьте app/config.php и запущен ли сервер БД.',
                0,
                $e
            );
        }

        // Согласуем время БД и PHP, иначе сравнение интервалов «поедет».
        self::$pdo->exec("SET time_zone = '+03:00'");

        return self::$pdo;
    }
}

final class Config
{
    private static ?array $config = null;

    public static function get(): array
    {
        if (self::$config === null) {
            self::$config = require __DIR__ . '/config.php';
        }
        return self::$config;
    }

    public static function value(string $path, mixed $default = null): mixed
    {
        $node = self::get();
        foreach (explode('.', $path) as $key) {
            if (!is_array($node) || !array_key_exists($key, $node)) {
                return $default;
            }
            $node = $node[$key];
        }
        return $node;
    }
}
