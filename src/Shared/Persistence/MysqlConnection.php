<?php

declare(strict_types=1);

namespace Gaby\Shared\Persistence;

use Gaby\Shared\Config\Env;
use PDO;

final class MysqlConnection
{
    /** @var PDO|null */
    private static $pdo = null;

    public static function create(): PDO
    {
        if (self::$pdo instanceof PDO) {
            return self::$pdo;
        }

        $host = Env::get('DB_HOST', '127.0.0.1');
        $port = Env::get('DB_PORT', '3306');
        $name = Env::get('DB_NAME', 'php_ddd_base');
        $user = Env::get('DB_USER', 'root');
        $password = Env::get('DB_PASS', '');
        $charset = Env::get('DB_CHARSET', 'utf8mb4');

        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=%s',
            $host === null || $host === '' ? '127.0.0.1' : $host,
            $port === null || $port === '' ? '3306' : $port,
            $name === null || $name === '' ? 'php_ddd_base' : $name,
            $charset === null || $charset === '' ? 'utf8mb4' : $charset
        );

        $pdo = new PDO($dsn, (string) $user, (string) $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_STRINGIFY_FETCHES => false,
        ]);

        self::$pdo = $pdo;

        return $pdo;
    }
}
