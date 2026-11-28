<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

/**
 * Subjects carry a free-form hex colour used to highlight them in cards,
 * the detail page and dashboard events. Existing subjects get the default.
 */
final class AddColorToSubjects extends AbstractMigration
{
    public function up(): void
    {
        $this->table('subjects')
            ->addColumn('color', 'string', [
                'limit' => 7,
                'default' => '#409EFF',
                'null' => false,
                'after' => 'kind',
            ])
            ->save();
    }

    public function down(): void
    {
        $this->table('subjects')
            ->removeColumn('color')
            ->save();
    }
}
