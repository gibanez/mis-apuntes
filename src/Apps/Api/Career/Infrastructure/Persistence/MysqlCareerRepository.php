<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Infrastructure\Persistence;

use Gaby\Apps\Api\Career\Domain\Career;
use Gaby\Apps\Api\Career\Domain\CareerRepositoryInterface;
use PDO;

final class MysqlCareerRepository implements CareerRepositoryInterface
{
    /** @var PDO */
    private $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function findById(string $id): ?Career
    {
        $statement = $this->pdo->prepare('SELECT * FROM careers WHERE id = :id');
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();

        return $row === false ? null : $this->hydrate($row);
    }

    /**
     * @return Career[]
     */
    public function findAll(): array
    {
        $rows = $this->pdo->query('SELECT * FROM careers ORDER BY seq ASC')->fetchAll();

        return array_map([$this, 'hydrate'], $rows);
    }

    public function save(Career $career): void
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO careers (id, name, description, duration_semesters, status)
             VALUES (:id, :name, :description, :duration_semesters, :status)
             ON DUPLICATE KEY UPDATE
                name = VALUES(name),
                description = VALUES(description),
                duration_semesters = VALUES(duration_semesters),
                status = VALUES(status)'
        );

        $statement->execute([
            'id' => $career->id(),
            'name' => $career->name(),
            'description' => $career->description(),
            'duration_semesters' => $career->durationSemesters(),
            'status' => $career->status(),
        ]);
    }

    public function delete(string $id): void
    {
        $statement = $this->pdo->prepare('DELETE FROM careers WHERE id = :id');
        $statement->execute(['id' => $id]);
    }

    /**
     * @param array<string, mixed> $row
     */
    private function hydrate(array $row): Career
    {
        return Career::fromPersistence(
            (string) $row['id'],
            (string) $row['name'],
            $row['description'] === null ? null : (string) $row['description'],
            $row['duration_semesters'] === null ? null : (int) $row['duration_semesters'],
            (string) $row['status']
        );
    }
}
