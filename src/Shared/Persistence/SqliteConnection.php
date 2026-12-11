<?php

declare(strict_types=1);

namespace Gaby\Shared\Persistence;

use Gaby\Shared\Config\Env;
use PDO;
use RuntimeException;

/**
 * SQLite connection used for local development (`DB_DRIVER=sqlite`). The file
 * path comes from `DB_PATH` and defaults to `storage/database.sqlite`; the
 * folder is created when missing and the file is ignored by git.
 */
final class SqliteConnection
{
    /** @var PDO|null */
    private static $pdo = null;

    public static function create(): PDO
    {
        if (self::$pdo instanceof PDO) {
            return self::$pdo;
        }

        $path = self::databasePath();
        $directory = dirname($path);

        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
            throw new RuntimeException('Could not create the SQLite directory: ' . $directory);
        }

        $pdo = new SqlitePdo('sqlite:' . $path, null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_STRINGIFY_FETCHES => false,
        ]);

        $pdo->exec('PRAGMA foreign_keys = ON');

        self::$pdo = $pdo;

        return $pdo;
    }

    public static function databasePath(): string
    {
        $path = Env::get('DB_PATH', 'storage/database.sqlite');

        if ($path === null || $path === '') {
            $path = 'storage/database.sqlite';
        }

        if (self::isAbsolute($path)) {
            return $path;
        }

        return Env::rootPath() . DIRECTORY_SEPARATOR
            . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $path);
    }

    private static function isAbsolute(string $path): bool
    {
        if ($path !== '' && ($path[0] === '/' || $path[0] === '\\')) {
            return true;
        }

        return preg_match('/^[A-Za-z]:[\\\\\\/]/', $path) === 1;
    }
}
