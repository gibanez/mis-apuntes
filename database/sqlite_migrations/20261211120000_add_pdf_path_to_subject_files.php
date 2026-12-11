<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

/**
 * SQLite mirror of the MySQL migration that adds `pdf_path`. The full schema
 * already declares the column, so this only touches databases created before
 * the conversion feature.
 */
final class AddPdfPathToSubjectFiles extends AbstractMigration
{
    public function up(): void
    {
        if ($this->hasTable('subject_files') && !$this->table('subject_files')->hasColumn('pdf_path')) {
            $this->table('subject_files')
                ->addColumn('pdf_path', 'text', ['null' => true, 'after' => 'stored_path'])
                ->update();
        }
    }

    public function down(): void
    {
        if ($this->hasTable('subject_files') && $this->table('subject_files')->hasColumn('pdf_path')) {
            $this->table('subject_files')
                ->removeColumn('pdf_path')
                ->update();
        }
    }
}
