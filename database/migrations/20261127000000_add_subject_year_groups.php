<?php

declare(strict_types=1);

use Gaby\Apps\Api\Career\Domain\Slug;
use Phinx\Migration\AbstractMigration;

/**
 * Adds per-career "year groups" (Año 1, Año 2, ...) that sit above subjects.
 * A subject points to one group; users can pick a default group to filter the
 * subject list in the menu. Groups are sub-entities of a career: deleting a
 * career cascades them and leaves subjects (and user preferences) ungrouped.
 *
 * MySQL does not roll back DDL inside Phinx transactions, so every step is
 * guarded and safe to re-run if a previous attempt stopped halfway.
 */
final class AddSubjectYearGroups extends AbstractMigration
{
    public function up(): void
    {
        if (!$this->hasTable('subject_year_groups')) {
            $this->table('subject_year_groups', ['id' => false, 'primary_key' => 'id'])
                ->addColumn('id', 'string', ['limit' => 36, 'null' => false])
                ->addColumn('career_id', 'string', ['limit' => 36, 'null' => false])
                ->addColumn('slug', 'string', ['limit' => Slug::MAX_LENGTH, 'null' => false])
                ->addColumn('name', 'string', ['limit' => 120, 'null' => false])
                ->addForeignKey('career_id', 'careers', 'id', [
                    'delete' => 'CASCADE',
                    'update' => 'CASCADE',
                ])
                ->addIndex(['career_id', 'slug'], ['unique' => true])
                ->create();

            $this->execute(
                'ALTER TABLE subject_year_groups ADD COLUMN seq INT UNSIGNED NOT NULL AUTO_INCREMENT UNIQUE AFTER id'
            );
        }

        $subjects = $this->table('subjects');
        if (!$subjects->hasColumn('year_group_id')) {
            $subjects->addColumn('year_group_id', 'string', ['limit' => 36, 'null' => true, 'after' => 'career_id'])
                ->save();
        }
        if (!$subjects->hasForeignKey('year_group_id')) {
            $subjects->addForeignKey('year_group_id', 'subject_year_groups', 'id', [
                'delete' => 'SET_NULL',
                'update' => 'CASCADE',
            ])->save();
        }

        $users = $this->table('users');
        if (!$users->hasColumn('default_year_group_id')) {
            $users->addColumn('default_year_group_id', 'string', ['limit' => 36, 'null' => true])
                ->save();
        }
        // Deleting a group must not leave a stale preference that hides every
        // subject in the menu: MySQL clears the column automatically.
        if (!$users->hasForeignKey('default_year_group_id')) {
            $users->addForeignKey('default_year_group_id', 'subject_year_groups', 'id', [
                'delete' => 'SET_NULL',
                'update' => 'CASCADE',
            ])->save();
        }
    }

    public function down(): void
    {
        $users = $this->table('users');
        if ($users->hasForeignKey('default_year_group_id')) {
            $users->dropForeignKey('default_year_group_id')->save();
        }
        if ($users->hasColumn('default_year_group_id')) {
            $users->removeColumn('default_year_group_id')->save();
        }

        $subjects = $this->table('subjects');
        if ($subjects->hasForeignKey('year_group_id')) {
            $subjects->dropForeignKey('year_group_id')->save();
        }
        if ($subjects->hasColumn('year_group_id')) {
            $subjects->removeColumn('year_group_id')->save();
        }

        if ($this->hasTable('subject_year_groups')) {
            $this->table('subject_year_groups')->drop()->save();
        }
    }
}
