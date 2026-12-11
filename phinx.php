<?php

declare(strict_types=1);

use Gaby\Shared\Config\Env;
use Gaby\Shared\Persistence\DatabaseConnection;
use Gaby\Shared\Persistence\MysqlDatabaseCreator;
use Gaby\Shared\Persistence\SqliteConnection;

require __DIR__ . '/vendor/autoload.php';

$value = static function (string $key, string $default): string {
    $v = Env::get($key, $default);

    return $v === null || $v === '' ? $default : $v;
};

$isSqlite = DatabaseConnection::driver() === DatabaseConnection::DRIVER_SQLITE;

// Phinx opens `phinxlog` before running any migration, so the MySQL database
// must exist first. SQLite creates its own file on connect.
$commandsNeedingDatabase = ['migrate', 'rollback', 'status', 'seed', 'breakpoint', 'mark'];
$command = isset($_SERVER['argv'][1]) ? (string) $_SERVER['argv'][1] : '';

if (!$isSqlite && in_array($command, $commandsNeedingDatabase, true)) {
    MysqlDatabaseCreator::ensureExists();
}

// SQLite has its own migration folder: the MySQL migrations use raw MySQL DDL
// (AUTO_INCREMENT, MODIFY COLUMN, information_schema), while the SQLite one
// keeps an equivalent schema for local development.
$migrationsDirectory = __DIR__ . DIRECTORY_SEPARATOR . 'database' . DIRECTORY_SEPARATOR
    . ($isSqlite ? 'sqlite_migrations' : 'migrations');

return [
    'paths' => [
        'migrations' => $migrationsDirectory,
    ],
    'environments' => [
        'default_migration_table' => 'phinxlog',
        'default_environment' => 'development',
        'development' => $isSqlite
            ? [
                'adapter' => 'sqlite',
                'name' => SqliteConnection::databasePath(),
                'suffix' => '',
            ]
            : [
                'adapter' => 'mysql',
                'host' => $value('DB_HOST', '127.0.0.1'),
                'port' => (int) $value('DB_PORT', '3306'),
                'name' => $value('DB_NAME', 'php_ddd_base'),
                'user' => $value('DB_USER', 'root'),
                'pass' => $value('DB_PASS', ''),
                'charset' => $value('DB_CHARSET', 'utf8mb4'),
                'collation' => $value('DB_COLLATION', 'utf8mb4_unicode_ci'),
            ],
    ],
];
