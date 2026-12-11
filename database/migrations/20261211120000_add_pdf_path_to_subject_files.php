<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

/**
 * Stores the PDF generated from a Word document (doc/docx) so the panel can
 * show it and the Markdown pipeline can read a stable format. Nullable because
 * conversion is optional and unavailable on environments without Gotenberg.
 */
final class AddPdfPathToSubjectFiles extends AbstractMigration
{
    public function up(): void
    {
        if (!$this->table('subject_files')->hasColumn('pdf_path')) {
            $this->table('subject_files')
                ->addColumn('pdf_path', 'string', [
                    'limit' => 255,
                    'null' => true,
                    'after' => 'stored_path',
                ])
                ->save();
        }
    }

    public function down(): void
    {
        if ($this->table('subject_files')->hasColumn('pdf_path')) {
            $this->table('subject_files')
                ->removeColumn('pdf_path')
                ->save();
        }
    }
}
