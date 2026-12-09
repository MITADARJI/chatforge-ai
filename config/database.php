<?php

declare(strict_types=1);

namespace Config;

use App\Helpers\Env;
use PDO;
use PDOException;

final class Database
{
    private static ?PDO $connection = null;

    public static function getConnection(): PDO
    {
        if (self::$connection !== null) {
            return self::$connection;
        }

        $host = Env::get('DB_HOST', '127.0.0.1');
        $port = Env::get('DB_PORT', '3306');
        $dbName = Env::get('DB_DATABASE', 'chatforge_ai');
        $username = Env::get('DB_USERNAME', 'root');
        $password = Env::get('DB_PASSWORD', 'root');

        $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $host, $port, $dbName);

        try {
            self::$connection = new PDO($dsn, $username, $password, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        } catch (PDOException $e) {
            error_log('[ChatForge DB] Connection failed: ' . $e->getMessage());
            throw new PDOException('Unable to connect to the database. Verify .env credentials and MySQL 8 service.');
        }

        return self::$connection;
    }
}
