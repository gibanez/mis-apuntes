<?php

declare(strict_types=1);

use Gaby\Apps\Api\Career\Domain\Slug;
use Phinx\Migration\AbstractMigration;

/**
 * Adds stable URL slugs to careers, subjects and subject sections. Existing
 * rows are backfilled from their name/title with the same Domain helper used
 * on creation, adding -2, -3... when two rows would collide.
 */
final class AddSlugs extends AbstractMigration
{
    /** @var array<int, array{0: string, 1: string}> */
    private const TABLES = [
        ['careers', 'name'],
        ['subjects', 'name'],
        ['subject_sections', 'title'],
    ];

    public function up(): void
    {
        foreach (self::TABLES as $definition) {
            $table = $this->table($definition[0]);

            if (!$table->hasColumn('slug')) {
                $table->addColumn('slug', 'string', ['limit' => Slug::MAX_LENGTH, 'null' => true])
                    ->save();
            }
        }

        foreach (self::TABLES as $definition) {
            $this->backfill($definition[0], $definition[1]);
        }

        foreach (self::TABLES as $definition) {
            $table = $this->table($definition[0]);
            $this->execute(
                sprintf(
                    'ALTER TABLE %s MODIFY slug VARCHAR(%d) NOT NULL',
                    $definition[0],
                    Slug::MAX_LENGTH
                )
            );

            if (!$table->hasIndex(array('slug'))) {
                $table->addIndex('slug', ['unique' => true])->save();
            }
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $definition) {
            $table = $this->table($definition[0]);

            if ($table->hasIndex(array('slug'))) {
                $table->removeIndex('slug')->save();
            }

            if ($table->hasColumn('slug')) {
                $table->removeColumn('slug')->save();
            }
        }
    }

    private function backfill(string $tableName, string $sourceColumn): void
    {
        $rows = $this->fetchAll(
            sprintf('SELECT id, %s AS source_value FROM %s ORDER BY seq ASC', $sourceColumn, $tableName)
        );
        $used = [];

        foreach ($rows as $row) {
            $base = Slug::fromName((string) $row['source_value']);
            $slug = $base;
            $number = 2;

            while (isset($used[$slug])) {
                $suffix = '-' . $number;
                $slug = substr($base, 0, Slug::MAX_LENGTH - strlen($suffix)) . $suffix;
                $number++;
            }

            $used[$slug] = true;
            $statement = $this->getAdapter()->getConnection()->prepare(
                sprintf('UPDATE %s SET slug = :slug WHERE id = :id', $tableName)
            );
            $statement->execute(['slug' => $slug, 'id' => (string) $row['id']]);
        }
    }
}
