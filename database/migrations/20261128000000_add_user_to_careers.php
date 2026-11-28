<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;
use Phinx\Migration\IrreversibleMigrationException;

/**
 * Careers become owned by a user. Everything below a career (subjects, year
 * groups, sections, notes, files, reminders, grades, study cards and AI tasks)
 * is reached through that career, so this single FK gives the whole tree a
 * real cascade when a user is deleted.
 *
 * Existing rows are assigned to the seeded admin user before the column
 * becomes NOT NULL. Slugs stop being globally unique and become unique inside
 * their owner (careers), career (subjects) and subject (sections), so two users
 * can use the same names independently.
 */
final class AddUserToCareers extends AbstractMigration
{
    public function up(): void
    {
        $careers = $this->table('careers');

        if (!$careers->hasColumn('user_id')) {
            $careers->addColumn('user_id', 'string', ['limit' => 36, 'null' => true])->update();
        }

        $admin = $this->fetchRow("SELECT id FROM users WHERE email = 'admin@example.com' LIMIT 1");
        if ($admin === false || !isset($admin['id'])) {
            throw new RuntimeException('Admin user not found; cannot assign existing careers.');
        }

        $this->execute("UPDATE careers SET user_id = '" . (string) $admin['id'] . "' WHERE user_id IS NULL");

        $orphans = $this->fetchRow('SELECT COUNT(*) AS total FROM careers WHERE user_id IS NULL OR user_id = \'\'');
        if ((int) $orphans['total'] > 0) {
            throw new RuntimeException('There are careers without an owner.');
        }

        $careers = $this->table('careers');
        if ($careers->hasColumn('user_id')) {
            $careers->changeColumn('user_id', 'string', ['limit' => 36, 'null' => false])->update();
        }

        $careers = $this->table('careers');
        if (!$careers->hasForeignKey('user_id')) {
            $careers->addForeignKey('user_id', 'users', 'id', [
                'delete' => 'CASCADE',
                'update' => 'CASCADE',
            ])->update();
        }

        if (!$this->hasIndex('careers', ['user_id', 'seq'])) {
            $this->execute('CREATE INDEX idx_careers_user_seq ON careers (user_id, seq)');
        }

        $this->dropIndexIfExists('careers', 'slug');
        $this->dropIndexIfExists('subjects', 'slug');
        $this->dropIndexIfExists('subject_sections', 'slug');

        $this->addUniqueIfMissing('careers', 'unq_careers_user_slug', ['user_id', 'slug']);
        $this->addUniqueIfMissing('subjects', 'unq_subjects_career_slug', ['career_id', 'slug']);
        $this->addUniqueIfMissing('subject_sections', 'unq_sections_subject_slug', ['subject_id', 'slug']);
    }

    public function down(): void
    {
        throw new IrreversibleMigrationException('Ownership backfill cannot be reversed safely.');
    }

    private function hasIndex(string $table, array $columns): bool
    {
        $parts = [];
        foreach ($columns as $position => $column) {
            $parts[] = 'SEQ_IN_INDEX = ' . ($position + 1) . " AND COLUMN_NAME = '" . $column . "'";
        }

        $row = $this->fetchRow(
            'SELECT COUNT(*) AS total FROM information_schema.STATISTICS '
            . 'WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = \'' . $table . '\' '
            . 'AND ' . implode(' AND ', $parts)
        );

        return $row !== false && (int) $row['total'] > 0;
    }

    private function dropIndexIfExists(string $table, string $index): void
    {
        $row = $this->fetchRow(
            'SELECT COUNT(*) AS total FROM information_schema.STATISTICS '
            . 'WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = \'' . $table . '\' '
            . 'AND INDEX_NAME = \'' . $index . '\''
        );

        if ($row !== false && (int) $row['total'] > 0) {
            $this->execute('DROP INDEX `' . $index . '` ON `' . $table . '`');
        }
    }

    private function addUniqueIfMissing(string $table, string $index, array $columns): void
    {
        if ($this->hasIndexByName($table, $index)) {
            return;
        }

        $quoted = array_map(function (string $column): string {
            return '`' . $column . '`';
        }, $columns);

        $this->execute(
            'CREATE UNIQUE INDEX `' . $index . '` ON `' . $table . '` (' . implode(', ', $quoted) . ')'
        );
    }

    private function hasIndexByName(string $table, string $index): bool
    {
        $row = $this->fetchRow(
            'SELECT COUNT(*) AS total FROM information_schema.STATISTICS '
            . 'WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = \'' . $table . '\' '
            . 'AND INDEX_NAME = \'' . $index . '\''
        );

        return $row !== false && (int) $row['total'] > 0;
    }
}
