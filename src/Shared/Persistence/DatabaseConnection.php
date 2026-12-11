<?php

declare(strict_types=1);

namespace Gaby\Shared\Persistence;

use Gaby\Shared\Config\Env;
use PDO;
use RuntimeException;

/**
 * Picks the PDO implementation from `DB_DRIVER` in `.env`: `mysql` (default,
 * production) or `sqlite` (local development without a MySQL server).
 */
final class DatabaseConnection
{
    public const DRIVER_MYSQL = 'mysql';
    public const DRIVER_SQLITE = 'sqlite';

    public static function create(): PDO
    {
        return self::driver() === self::DRIVER_SQLITE
            ? SqliteConnection::create()
            : MysqlConnection::create();
    }

    public static function driver(): string
    {
        $driver = strtolower(trim((string) Env::get('DB_DRIVER', self::DRIVER_MYSQL)));

        if ($driver === '') {
            return self::DRIVER_MYSQL;
        }

        if ($driver !== self::DRIVER_MYSQL && $driver !== self::DRIVER_SQLITE) {
            throw new RuntimeException(
                'Unsupported DB_DRIVER "' . $driver . '". Use "mysql" or "sqlite".'
            );
        }

        return $driver;
    }
}
