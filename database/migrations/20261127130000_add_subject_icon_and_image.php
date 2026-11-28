<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

/**
 * Adds a free-form icon (emoji) and a single cover image to each subject.
 */
final class AddSubjectIconAndImage extends AbstractMigration
{
    public function up(): void
    {
        $table = $this->table('subjects');
        $changed = false;

        if (!$table->hasColumn('icon')) {
            $table->addColumn('icon', 'string', [
                'limit' => 64,
                'null' => true,
                'after' => 'color',
            ]);
            $changed = true;
        }

        if (!$table->hasColumn('image_path')) {
            $table->addColumn('image_path', 'string', [
                'limit' => 255,
                'null' => true,
                'after' => 'icon',
            ]);
            $changed = true;
        }

        if ($changed) {
            $table->save();
        }
    }

    public function down(): void
    {
        $table = $this->table('subjects');
        $changed = false;

        if ($table->hasColumn('image_path')) {
            $table->removeColumn('image_path');
            $changed = true;
        }

        if ($table->hasColumn('icon')) {
            $table->removeColumn('icon');
            $changed = true;
        }

        if ($changed) {
            $table->save();
        }
    }
}
