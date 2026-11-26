<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

/**
 * A subject can now have several weekly slots, so the single schedule columns
 * move to their own child table (cascade on delete). Teacher details are
 * optional fields on the subject itself.
 *
 * Every step is guarded because MySQL does not roll back DDL: a failed run can
 * leave the child table behind, and re-running must resume from that point.
 */
final class SubjectSchedulesAndTeacher extends AbstractMigration
{
    public function up(): void
    {
        if (!$this->hasTable('subject_schedules')) {
            $this->table('subject_schedules', ['id' => false, 'primary_key' => 'id'])
                ->addColumn('id', 'string', ['limit' => 36, 'null' => false])
                ->addColumn('subject_id', 'string', ['limit' => 36, 'null' => false])
                ->addColumn('weekday', 'string', ['limit' => 10, 'null' => false])
                ->addColumn('start_time', 'time', ['null' => false])
                ->addColumn('end_time', 'time', ['null' => false])
                ->addForeignKey('subject_id', 'subjects', 'id', [
                    'delete' => 'CASCADE',
                    'update' => 'CASCADE',
                ])
                ->create();
        }

        if (!$this->hasColumn('subject_schedules', 'seq')) {
            $this->execute(
                'ALTER TABLE subject_schedules ADD COLUMN seq INT UNSIGNED NOT NULL AUTO_INCREMENT UNIQUE AFTER id'
            );
        }

        // Preserve the one slot that existed before this migration, once per subject.
        if ($this->hasColumn('subjects', 'weekday')) {
            $this->execute(
                'INSERT INTO subject_schedules (id, subject_id, weekday, start_time, end_time)
                 SELECT UUID(), s.id, s.weekday, s.start_time, s.end_time
                 FROM subjects s
                 WHERE s.weekday IS NOT NULL AND s.start_time IS NOT NULL AND s.end_time IS NOT NULL
                   AND NOT EXISTS (
                       SELECT 1 FROM subject_schedules ss WHERE ss.subject_id = s.id
                   )'
            );
        }

        if (!$this->hasColumn('subjects', 'teacher_name')) {
            $this->table('subjects')
                ->addColumn('teacher_name', 'string', ['limit' => 120, 'null' => true, 'after' => 'status'])
                ->update();
        }

        if (!$this->hasColumn('subjects', 'teacher_phone')) {
            $this->table('subjects')
                ->addColumn('teacher_phone', 'string', ['limit' => 30, 'null' => true, 'after' => 'teacher_name'])
                ->update();
        }

        if ($this->hasColumn('subjects', 'weekday')) {
            $this->execute('ALTER TABLE subjects DROP COLUMN weekday, DROP COLUMN start_time, DROP COLUMN end_time');
        }
    }

    public function down(): void
    {
        if (!$this->hasColumn('subjects', 'weekday')) {
            $this->table('subjects')
                ->addColumn('weekday', 'string', ['limit' => 10, 'null' => true, 'after' => 'workload_hours'])
                ->addColumn('start_time', 'time', ['null' => true, 'after' => 'weekday'])
                ->addColumn('end_time', 'time', ['null' => true, 'after' => 'start_time'])
                ->update();

            foreach (['weekday', 'start_time', 'end_time'] as $column) {
                $this->execute(
                    'UPDATE subjects s SET ' . $column . ' = (
                        SELECT ss.' . $column . ' FROM subject_schedules ss
                        WHERE ss.subject_id = s.id ORDER BY ss.seq ASC LIMIT 1
                     )'
                );
            }
        }

        if ($this->hasColumn('subjects', 'teacher_name')) {
            $this->table('subjects')->removeColumn('teacher_name')->update();
        }

        if ($this->hasColumn('subjects', 'teacher_phone')) {
            $this->table('subjects')->removeColumn('teacher_phone')->update();
        }

        if ($this->hasTable('subject_schedules')) {
            $this->table('subject_schedules')->drop()->save();
        }
    }

    private function hasColumn(string $table, string $column): bool
    {
        return $this->fetchRow('SHOW COLUMNS FROM `' . $table . "` LIKE '" . $column . "'") !== false;
    }
}
