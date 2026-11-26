<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

/**
 * Files attached to subjects. They are a sub-entity of a subject, so the FK
 * cascades deletes. `seq` keeps insertion order because MySQL has no rowid.
 */
final class CreateSubjectFilesTable extends AbstractMigration
{
    public function up(): void
    {
        $this->table('subject_files', ['id' => false, 'primary_key' => 'id'])
            ->addColumn('id', 'string', ['limit' => 36, 'null' => false])
            ->addColumn('subject_id', 'string', ['limit' => 36, 'null' => false])
            ->addColumn('original_name', 'string', ['limit' => 255, 'null' => false])
            ->addColumn('stored_path', 'string', ['limit' => 255, 'null' => false])
            ->addColumn('mime_type', 'string', ['limit' => 150, 'null' => false])
            ->addColumn('size_bytes', 'integer', ['limit' => 10, 'null' => false])
            ->addForeignKey('subject_id', 'subjects', 'id', [
                'delete' => 'CASCADE',
                'update' => 'CASCADE',
            ])
            ->create();

        $this->execute(
            'ALTER TABLE subject_files ADD COLUMN seq INT UNSIGNED NOT NULL AUTO_INCREMENT UNIQUE AFTER id'
        );
    }

    public function down(): void
    {
        $this->table('subject_files')->drop()->save();
    }
}
