<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

/**
 * Optional weekly class slot for a subject: weekday + start/end time.
 * All three columns are null when the subject has no schedule yet.
 */
final class AddSubjectSchedule extends AbstractMigration
{
    public function up(): void
    {
        $this->table('subjects')
            ->addColumn('weekday', 'string', ['limit' => 10, 'null' => true, 'after' => 'workload_hours'])
            ->addColumn('start_time', 'time', ['null' => true, 'after' => 'weekday'])
            ->addColumn('end_time', 'time', ['null' => true, 'after' => 'start_time'])
            ->addIndex(['weekday'])
            ->update();
    }

    public function down(): void
    {
        $this->table('subjects')
            ->removeIndex(['weekday'])
            ->removeColumn('end_time')
            ->removeColumn('start_time')
            ->removeColumn('weekday')
            ->update();
    }
}
