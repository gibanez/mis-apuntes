<?php

declare(strict_types=1);

use Gaby\Shared\Persistence\MysqlDatabaseCreator;
use Phinx\Migration\AbstractMigration;
use Phinx\Migration\IrreversibleMigrationException;

/**
 * Ensures the MySQL database exists with the project charset/collation.
 * Phinx also ensures this in phinx.php before opening `phinxlog`, so this
 * migration is idempotent and keeps the DDL under version control.
 */
final class CreateDatabase extends AbstractMigration
{
    public function up(): void
    {
        MysqlDatabaseCreator::ensureExists();
    }

    public function down(): void
    {
        // Dropping a database would destroy data; do it manually with a backup.
        throw new IrreversibleMigrationException();
    }
}
