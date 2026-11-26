<?php

declare(strict_types=1);

namespace Gaby\Shared\Persistence;

use Gaby\Shared\Config\Env;
use PDO;
use PDOException;

/**
 * Creates an empty MySQL database (if missing) using a connection without
 * `dbname`. Phinx needs the database to exist before it can open `phinxlog`.
 */
final class MysqlDatabaseCreator
{
    public static function ensureExists(): void
    {
        $host = self::value('DB_HOST', '127.0.0.1');
        $port = self::value('DB_PORT', '3306');
        $name = self::value('DB_NAME', 'php_ddd_base');
        $user = self::value('DB_USER', 'root');
        $password = self::value('DB_PASS', '');
        $charset = self::value('DB_CHARSET', 'utf8mb4');
        $collation = self::value('DB_COLLATION', 'utf8mb4_unicode_ci');

        if (!preg_match('/^[A-Za-z0-9_]+$/', $name)) {
            throw new PDOException('Invalid DB_NAME: only letters, digits and underscores are allowed.');
        }

        if (!preg_match('/^[A-Za-z0-9_]+$/', $charset) || !preg_match('/^[A-Za-z0-9_]+$/', $collation)) {
            throw new PDOException('Invalid DB_CHARSET or DB_COLLATION.');
        }

        $pdo = new PDO(
            sprintf('mysql:host=%s;port=%s;charset=%s', $host, $port, $charset),
            $user,
            $password,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );

        $pdo->exec(sprintf(
            'CREATE DATABASE IF NOT EXISTS `%s` CHARACTER SET %s COLLATE %s',
            $name,
            $charset,
            $collation
        ));
    }

    private static function value(string $key, string $default): string
    {
        $value = Env::get($key, $default);

        return $value === null || $value === '' ? $default : $value;
    }
}
