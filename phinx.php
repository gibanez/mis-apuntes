<?php

declare(strict_types=1);

use Gaby\Shared\Config\Env;
use Gaby\Shared\Persistence\MysqlDatabaseCreator;

require __DIR__ . '/vendor/autoload.php';

// Phinx opens `phinxlog` before running any migration, so the database must
// exist first. Only do this for commands that actually connect to MySQL.
$commandsNeedingDatabase = ['migrate', 'rollback', 'status', 'seed', 'breakpoint', 'mark'];
$command = isset($_SERVER['argv'][1]) ? (string) $_SERVER['argv'][1] : '';

if (in_array($command, $commandsNeedingDatabase, true)) {
    MysqlDatabaseCreator::ensureExists();
}

$value = static function (string $key, string $default): string {
    $v = Env::get($key, $default);

    return $v === null || $v === '' ? $default : $v;
};

return [
    'paths' => [
        'migrations' => __DIR__ . DIRECTORY_SEPARATOR . 'database' . DIRECTORY_SEPARATOR . 'migrations',
    ],
    'environments' => [
        'default_migration_table' => 'phinxlog',
        'default_environment' => 'development',
        'development' => [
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
