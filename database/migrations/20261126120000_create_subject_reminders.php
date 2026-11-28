<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

/**
 * Dated events of a subject (exam, talk, partial, homework delivery). The same
 * row is a reminder before the event and a grade record afterwards, so grades
 * stay attached to the event they belong to. The FK cascades with the subject.
 */
final class CreateSubjectReminders extends AbstractMigration
{
    public function up(): void
    {
        $this->table('subject_reminders', ['id' => false, 'primary_key' => 'id'])
            ->addColumn('id', 'string', ['limit' => 36, 'null' => false])
            ->addColumn('subject_id', 'string', ['limit' => 36, 'null' => false])
            ->addColumn('type', 'string', ['limit' => 20, 'null' => false])
            ->addColumn('title', 'string', ['limit' => 190, 'null' => false])
            ->addColumn('description', 'text', ['null' => true])
            ->addColumn('due_date', 'date', ['null' => false])
            ->addColumn('due_time', 'time', ['null' => true])
            ->addColumn('grade', 'string', ['limit' => 32, 'null' => true])
            ->addForeignKey('subject_id', 'subjects', 'id', [
                'delete' => 'CASCADE',
                'update' => 'CASCADE',
            ])
            ->create();

        $this->execute(
            'ALTER TABLE subject_reminders ADD COLUMN seq INT UNSIGNED NOT NULL AUTO_INCREMENT UNIQUE AFTER id'
        );
    }

    public function down(): void
    {
        $this->table('subject_reminders')->drop()->save();
    }
}
