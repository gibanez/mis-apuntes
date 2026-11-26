<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

/**
 * Subjects are either regular or promotional. Existing rows keep the regular
 * default so no data migration is needed.
 */
final class AddSubjectKind extends AbstractMigration
{
    public function up(): void
    {
        $this->table('subjects')
            ->addColumn('kind', 'string', [
                'limit' => 20,
                'default' => 'regular',
                'null' => false,
                'after' => 'status',
            ])
            ->save();
    }

    public function down(): void
    {
        $this->table('subjects')
            ->removeColumn('kind')
            ->save();
    }
}
