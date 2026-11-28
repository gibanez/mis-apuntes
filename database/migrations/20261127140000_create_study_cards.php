<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

/**
 * Flashcards generated from subject notes. Each card keeps its own spaced
 * repetition state; FKs cascade when the subject, section or source note is
 * removed.
 */
final class CreateStudyCards extends AbstractMigration
{
    public function up(): void
    {
        if ($this->hasTable('study_cards')) {
            return;
        }

        $this->table('study_cards', ['id' => false, 'primary_key' => 'id'])
            ->addColumn('id', 'string', ['limit' => 36, 'null' => false])
            ->addColumn('subject_id', 'string', ['limit' => 36, 'null' => false])
            ->addColumn('section_id', 'string', ['limit' => 36, 'null' => true])
            ->addColumn('note_id', 'string', ['limit' => 36, 'null' => true])
            ->addColumn('front', 'string', ['limit' => 500, 'null' => false])
            ->addColumn('back', 'text', ['null' => false])
            ->addColumn('repetitions', 'integer', ['default' => 0, 'null' => false])
            ->addColumn('interval_days', 'integer', ['default' => 0, 'null' => false])
            ->addColumn('next_review_at', 'datetime', ['null' => false])
            ->addColumn('last_reviewed_at', 'datetime', ['null' => true])
            ->addColumn('created_at', 'datetime', ['null' => false])
            ->addForeignKey('subject_id', 'subjects', 'id', [
                'delete' => 'CASCADE',
                'update' => 'CASCADE',
            ])
            ->addForeignKey('section_id', 'subject_sections', 'id', [
                'delete' => 'CASCADE',
                'update' => 'CASCADE',
            ])
            ->addForeignKey('note_id', 'subject_section_notes', 'id', [
                'delete' => 'CASCADE',
                'update' => 'CASCADE',
            ])
            ->create();

        $this->execute(
            'ALTER TABLE study_cards ADD COLUMN seq INT UNSIGNED NOT NULL AUTO_INCREMENT UNIQUE AFTER id'
        );
    }

    public function down(): void
    {
        $this->table('study_cards')->drop()->save();
    }
}
