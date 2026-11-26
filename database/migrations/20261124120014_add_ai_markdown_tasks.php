<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

/**
 * Queue for AI-generated Markdown summaries. The result is stored on the file
 * itself so it can be read as chat context without extra queries.
 */
final class AddAiMarkdownTasks extends AbstractMigration
{
    public function up(): void
    {
        $this->table('subject_files')
            ->addColumn('ai_markdown', 'text', ['null' => true, 'after' => 'ocr_text'])
            ->addColumn('ai_markdown_status', 'string', [
                'limit' => 20,
                'null' => true,
                'after' => 'ai_markdown',
            ])
            ->addColumn('ai_markdown_error', 'text', [
                'null' => true,
                'after' => 'ai_markdown_status',
            ])
            ->save();

        $this->table('ai_tasks', ['id' => false, 'primary_key' => 'id'])
            ->addColumn('id', 'string', ['limit' => 36, 'null' => false])
            ->addColumn('type', 'string', ['limit' => 50, 'null' => false])
            ->addColumn('subject_file_id', 'string', ['limit' => 36, 'null' => false])
            ->addColumn('status', 'string', [
                'limit' => 20,
                'null' => false,
                'default' => 'pending',
            ])
            ->addColumn('attempts', 'integer', ['limit' => 10, 'null' => false, 'default' => 0])
            ->addColumn('last_error', 'text', ['null' => true])
            ->addColumn('created_at', 'datetime', ['null' => false])
            ->addColumn('updated_at', 'datetime', ['null' => true])
            ->addIndex(['status'])
            ->addForeignKey('subject_file_id', 'subject_files', 'id', [
                'delete' => 'CASCADE',
                'update' => 'CASCADE',
            ])
            ->create();

        // MySQL has no rowid; seq keeps insertion order like the other tables.
        $this->execute('ALTER TABLE ai_tasks ADD COLUMN seq INT UNSIGNED NOT NULL AUTO_INCREMENT UNIQUE AFTER id');
    }

    public function down(): void
    {
        $this->table('ai_tasks')->drop()->save();

        $this->table('subject_files')
            ->removeColumn('ai_markdown_error')
            ->removeColumn('ai_markdown_status')
            ->removeColumn('ai_markdown')
            ->save();
    }
}
