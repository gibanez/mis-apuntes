<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

/**
 * Sections group files and user-written notes inside a subject. Files stay in
 * subject_files: a section only links them, so the same file can belong to
 * several sections. Notes and links cascade when the section is deleted.
 */
final class CreateSubjectSectionsAndNotes extends AbstractMigration
{
    public function up(): void
    {
        $this->table('subject_sections', ['id' => false, 'primary_key' => 'id'])
            ->addColumn('id', 'string', ['limit' => 36, 'null' => false])
            ->addColumn('subject_id', 'string', ['limit' => 36, 'null' => false])
            ->addColumn('title', 'string', ['limit' => 190, 'null' => false])
            ->addForeignKey('subject_id', 'subjects', 'id', [
                'delete' => 'CASCADE',
                'update' => 'CASCADE',
            ])
            ->create();

        $this->execute(
            'ALTER TABLE subject_sections ADD COLUMN seq INT UNSIGNED NOT NULL AUTO_INCREMENT UNIQUE AFTER id'
        );

        $this->table('subject_section_notes', ['id' => false, 'primary_key' => 'id'])
            ->addColumn('id', 'string', ['limit' => 36, 'null' => false])
            ->addColumn('section_id', 'string', ['limit' => 36, 'null' => false])
            ->addColumn('title', 'string', ['limit' => 190, 'null' => true])
            ->addColumn('content', 'text', ['null' => false])
            ->addForeignKey('section_id', 'subject_sections', 'id', [
                'delete' => 'CASCADE',
                'update' => 'CASCADE',
            ])
            ->create();

        $this->execute(
            'ALTER TABLE subject_section_notes ADD COLUMN seq INT UNSIGNED NOT NULL AUTO_INCREMENT UNIQUE AFTER id'
        );

        $this->table('subject_section_files', ['id' => false, 'primary_key' => ['section_id', 'file_id']])
            ->addColumn('section_id', 'string', ['limit' => 36, 'null' => false])
            ->addColumn('file_id', 'string', ['limit' => 36, 'null' => false])
            ->addForeignKey('section_id', 'subject_sections', 'id', [
                'delete' => 'CASCADE',
                'update' => 'CASCADE',
            ])
            ->addForeignKey('file_id', 'subject_files', 'id', [
                'delete' => 'CASCADE',
                'update' => 'CASCADE',
            ])
            ->create();

        $this->execute(
            'ALTER TABLE subject_section_files ADD COLUMN seq INT UNSIGNED NOT NULL AUTO_INCREMENT UNIQUE AFTER section_id'
        );
    }

    public function down(): void
    {
        $this->table('subject_section_files')->drop()->save();
        $this->table('subject_section_notes')->drop()->save();
        $this->table('subject_sections')->drop()->save();
    }
}
