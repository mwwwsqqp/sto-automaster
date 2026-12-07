<?php
declare(strict_types=1);

final class Database
{
    public static function path(): string
    {
        return getenv('STO_DB') ?: dirname(__DIR__) . '/data/sto.sqlite';
    }

    public static function connect(): PDO
    {
        $path = self::path();
        if (!is_file($path)) {
            throw new RuntimeException('База даних не знайдена. Виконайте: php database/seed.php');
        }
        $pdo = new PDO('sqlite:' . $path);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $pdo->exec('PRAGMA foreign_keys = ON');
        // LOWER() у SQLite не знає кирилиці — додаємо Unicode-варіант для пошуку
        $pdo->sqliteCreateFunction('mb_lower', fn($v) => mb_strtolower((string) $v), 1);
        return $pdo;
    }
}
