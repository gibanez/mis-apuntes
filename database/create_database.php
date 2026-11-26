<?php

declare(strict_types=1);

use Gaby\Shared\Persistence\MysqlDatabaseCreator;

require __DIR__ . '/../vendor/autoload.php';

try {
    MysqlDatabaseCreator::ensureExists();

    echo sprintf("Database `%s` is ready.\n", (string) (Gaby\Shared\Config\Env::get('DB_NAME', 'php_ddd_base')));
} catch (PDOException $e) {
    fwrite(STDERR, 'Could not create database: ' . $e->getMessage() . "\n");
    exit(1);
}
