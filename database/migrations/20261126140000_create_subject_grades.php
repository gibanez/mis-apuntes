<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

/**
 * Grades are dated records of a subject with a free-form result, an optional
 * description and images. Images stay in subject_files: a grade only links
 * them, so the same photo can appear in several grades. Both tables cascade
 * when their parent is deleted.
 */
final class CreateSubjectGrades extends AbstractMigration
{
    public function up(): void
    {
        $this->table('subject_grades', ['id' => false, 'primary_key' => 'id'])
            ->addColumn('id', 'string', ['limit' => 36, 'null' => false])
            ->addColumn('subject_id', 'string', ['limit' => 36, 'null' => false])
            ->addColumn('grade', 'string', ['limit' => 32, 'null' => false])
            ->addColumn('graded_at', 'date', ['null' => false])
            ->addColumn('description', 'text', ['null' => true])
            ->addForeignKey('subject_id', 'subjects', 'id', [
                'delete' => 'CASCADE',
                'update' => 'CASCADE',
            ])
            ->create();

        $this->execute(
            'ALTER TABLE subject_grades ADD COLUMN seq INT UNSIGNED NOT NULL AUTO_INCREMENT UNIQUE AFTER id'
        );

        $this->table('subject_grade_files', ['id' => false, 'primary_key' => ['grade_id', 'file_id']])
            ->addColumn('grade_id', 'string', ['limit' => 36, 'null' => false])
            ->addColumn('file_id', 'string', ['limit' => 36, 'null' => false])
            ->addForeignKey('grade_id', 'subject_grades', 'id', [
                'delete' => 'CASCADE',
                'update' => 'CASCADE',
            ])
            ->addForeignKey('file_id', 'subject_files', 'id', [
                'delete' => 'CASCADE',
                'update' => 'CASCADE',
            ])
            ->create();

        $this->execute(
            'ALTER TABLE subject_grade_files ADD COLUMN seq INT UNSIGNED NOT NULL AUTO_INCREMENT UNIQUE AFTER grade_id'
        );
    }

    public function down(): void
    {
        $this->table('subject_grade_files')->drop()->save();
        $this->table('subject_grades')->drop()->save();
    }
}
