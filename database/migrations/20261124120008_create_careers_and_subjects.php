<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

/**
 * Study careers and their subjects. Subjects are a sub-entity of a career:
 * the FK cascades deletes and all subject routes are nested under a career.
 * `seq` keeps insertion order because MySQL has no rowid.
 */
final class CreateCareersAndSubjects extends AbstractMigration
{
    public function up(): void
    {
        $this->table('careers', ['id' => false, 'primary_key' => 'id'])
            ->addColumn('id', 'string', ['limit' => 36, 'null' => false])
            ->addColumn('name', 'string', ['limit' => 190, 'null' => false])
            ->addColumn('description', 'text', ['null' => true])
            ->addColumn('duration_semesters', 'integer', ['limit' => 3, 'null' => true])
            ->addColumn('status', 'string', ['limit' => 20, 'default' => 'active', 'null' => false])
            ->create();

        $this->execute(
            'ALTER TABLE careers ADD COLUMN seq INT UNSIGNED NOT NULL AUTO_INCREMENT UNIQUE AFTER id'
        );

        $this->table('subjects', ['id' => false, 'primary_key' => 'id'])
            ->addColumn('id', 'string', ['limit' => 36, 'null' => false])
            ->addColumn('career_id', 'string', ['limit' => 36, 'null' => false])
            ->addColumn('name', 'string', ['limit' => 190, 'null' => false])
            ->addColumn('description', 'text', ['null' => true])
            ->addColumn('semester', 'integer', ['limit' => 3, 'null' => true])
            ->addColumn('credits', 'integer', ['limit' => 3, 'null' => true])
            ->addColumn('workload_hours', 'integer', ['limit' => 5, 'null' => true])
            ->addColumn('status', 'string', ['limit' => 20, 'default' => 'active', 'null' => false])
            ->addForeignKey('career_id', 'careers', 'id', ['delete' => 'CASCADE', 'update' => 'CASCADE'])
            ->create();

        $this->execute(
            'ALTER TABLE subjects ADD COLUMN seq INT UNSIGNED NOT NULL AUTO_INCREMENT UNIQUE AFTER id'
        );
    }

    public function down(): void
    {
        $this->table('subjects')->drop()->save();
        $this->table('careers')->drop()->save();
    }
}
