<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;
use Phinx\Migration\IrreversibleMigrationException;

/**
 * A long PDF can produce hundreds of KB of text: one real 277-page document
 * generated ~790 KB of extracted text, well past MySQL's TEXT limit of 65,535
 * bytes, so the Markdown task failed with a 1406 error. MEDIUMTEXT (16 MB)
 * covers any realistic subject document.
 */
final class WidenMarkdownColumns extends AbstractMigration
{
    public function up(): void
    {
        $this->execute('ALTER TABLE subject_files MODIFY COLUMN ai_markdown MEDIUMTEXT NULL');
        $this->execute('ALTER TABLE subject_files MODIFY COLUMN ocr_text MEDIUMTEXT NULL');
    }

    public function down(): void
    {
        throw new IrreversibleMigrationException(
            'Not reversible: stored Markdown/OCR may exceed the old TEXT limit.'
        );
    }
}
