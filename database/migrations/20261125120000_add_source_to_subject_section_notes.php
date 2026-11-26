<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

/**
 * Section notes know where they came from: manually written by the user or
 * saved from an AI answer. Existing notes are treated as manual.
 */
final class AddSourceToSubjectSectionNotes extends AbstractMigration
{
    public function up(): void
    {
        $table = $this->table('subject_section_notes');

        if ($table->hasColumn('source')) {
            return;
        }

        $table->addColumn('source', 'string', [
            'limit' => 16,
            'default' => 'manual',
            'null' => false,
            'after' => 'content',
        ])->save();
    }

    public function down(): void
    {
        $table = $this->table('subject_section_notes');

        if (!$table->hasColumn('source')) {
            return;
        }

        $table->removeColumn('source')->save();
    }
}
