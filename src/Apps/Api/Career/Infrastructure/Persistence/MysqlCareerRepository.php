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

    public function findByIdOrSlug(string $idOrSlug): ?Career
    {
        return $this->findById($idOrSlug) ?? $this->findBySlug($idOrSlug);
    }

    public function findByIdForUser(string $id, string $userId): ?Career
    {
        $statement = $this->pdo->prepare('SELECT * FROM careers WHERE id = :id AND user_id = :user_id');
        $statement->execute(['id' => $id, 'user_id' => $userId]);
        $row = $statement->fetch();

        return $row === false ? null : $this->hydrate($row);
    }

    public function findByIdOrSlugForUser(string $idOrSlug, string $userId): ?Career
    {
        return $this->findByIdForUser($idOrSlug, $userId) ?? $this->findBySlugForUser($idOrSlug, $userId);
    }

    public function existsBySlug(string $slug, ?string $excludeId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM careers WHERE slug = :slug';
        $params = ['slug' => $slug];

        if ($excludeId !== null) {
            $sql .= ' AND id <> :exclude_id';
            $params['exclude_id'] = $excludeId;
        }

        $statement = $this->pdo->prepare($sql);
        $statement->execute($params);

        return (int) $statement->fetchColumn() > 0;
    }

    public function existsBySlugForUser(string $slug, string $userId, ?string $excludeId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM careers WHERE slug = :slug AND user_id = :user_id';
        $params = ['slug' => $slug, 'user_id' => $userId];

        if ($excludeId !== null) {
            $sql .= ' AND id <> :exclude_id';
            $params['exclude_id'] = $excludeId;
        }

        $statement = $this->pdo->prepare($sql);
        $statement->execute($params);

        return (int) $statement->fetchColumn() > 0;
    }

    /**
     * @return Career[]
     */
    public function findAll(): array
    {
        $rows = $this->pdo->query('SELECT * FROM careers ORDER BY seq ASC')->fetchAll();

        return array_map([$this, 'hydrate'], $rows);
    }

    /**
     * @return Career[]
     */
    public function findAllForUser(string $userId): array
    {
        $statement = $this->pdo->prepare('SELECT * FROM careers WHERE user_id = :user_id ORDER BY seq ASC');
        $statement->execute(['user_id' => $userId]);

        return array_map([$this, 'hydrate'], $statement->fetchAll());
    }

    public function save(Career $career): void
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO careers (id, user_id, slug, name, description, duration_semesters, status)
             VALUES (:id, :user_id, :slug, :name, :description, :duration_semesters, :status)
             ON DUPLICATE KEY UPDATE
                slug = VALUES(slug),
                name = VALUES(name),
                description = VALUES(description),
                duration_semesters = VALUES(duration_semesters),
                status = VALUES(status)'
        );

        $statement->execute([
            'id' => $career->id(),
            'user_id' => $career->userId(),
            'slug' => $career->slug(),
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

    private function findBySlug(string $slug): ?Career
    {
        $statement = $this->pdo->prepare('SELECT * FROM careers WHERE slug = :slug LIMIT 1');
        $statement->execute(['slug' => $slug]);
        $row = $statement->fetch();

        return $row === false ? null : $this->hydrate($row);
    }

    private function findBySlugForUser(string $slug, string $userId): ?Career
    {
        $statement = $this->pdo->prepare(
            'SELECT * FROM careers WHERE slug = :slug AND user_id = :user_id LIMIT 1'
        );
        $statement->execute(['slug' => $slug, 'user_id' => $userId]);
        $row = $statement->fetch();

        return $row === false ? null : $this->hydrate($row);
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
            (string) $row['status'],
            isset($row['slug']) ? (string) $row['slug'] : null,
            isset($row['user_id']) ? (string) $row['user_id'] : 'user-1'
        );
    }
}
