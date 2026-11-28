<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

/**
 * Adds an optional contact email for the teacher of a subject.
 */
final class AddTeacherEmailToSubjects extends AbstractMigration
{
    public function up(): void
    {
        if (!$this->table('subjects')->hasColumn('teacher_email')) {
            $this->table('subjects')
                ->addColumn('teacher_email', 'string', [
                    'limit' => 190,
                    'null' => true,
                    'after' => 'teacher_phone',
                ])
                ->save();
        }
    }

    public function down(): void
    {
        if ($this->table('subjects')->hasColumn('teacher_email')) {
            $this->table('subjects')
                ->removeColumn('teacher_email')
                ->save();
        }
    }
}
