<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

/**
 * Plain text extracted from image attachments by Tesseract. Nullable because
 * OCR is optional and may not be installed on every environment.
 */
final class AddOcrTextToSubjectFiles extends AbstractMigration
{
    public function up(): void
    {
        $this->table('subject_files')
            ->addColumn('ocr_text', 'text', ['null' => true, 'after' => 'size_bytes'])
            ->save();
    }

    public function down(): void
    {
        $this->table('subject_files')
            ->removeColumn('ocr_text')
            ->save();
    }
}
