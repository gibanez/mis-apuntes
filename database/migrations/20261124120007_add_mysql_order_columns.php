<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

/**
 * MySQL has no SQLite `rowid`. An auto-increment column keeps insertion order
 * for listings (`pages` oldest first, `inquiries` newest first).
 */
final class AddMysqlOrderColumns extends AbstractMigration
{
    public function up(): void
    {
        $this->execute(
            'ALTER TABLE pages ADD COLUMN seq INT UNSIGNED NOT NULL AUTO_INCREMENT UNIQUE AFTER id'
        );
        $this->execute(
            'ALTER TABLE inquiries ADD COLUMN seq INT UNSIGNED NOT NULL AUTO_INCREMENT UNIQUE AFTER id'
        );
    }

    public function down(): void
    {
        $this->execute('ALTER TABLE inquiries DROP COLUMN seq');
        $this->execute('ALTER TABLE pages DROP COLUMN seq');
    }
}
