<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Infrastructure\Persistence;

use Gaby\Apps\Api\Career\Domain\SubjectYearGroup;
use Gaby\Apps\Api\Career\Domain\SubjectYearGroupRepositoryInterface;
use PDO;

final class MysqlSubjectYearGroupRepository implements SubjectYearGroupRepositoryInterface
{
    /** @var PDO */
    private $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function findById(string $id): ?SubjectYearGroup
    {
        $statement = $this->pdo->prepare('SELECT * FROM subject_year_groups WHERE id = :id');
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();

        return $row === false ? null : $this->hydrate($row);
    }

    public function findByIdOrSlug(string $idOrSlug): ?SubjectYearGroup
    {
        $found = $this->findById($idOrSlug);
        if ($found !== null) {
            return $found;
        }

        $statement = $this->pdo->prepare(
            'SELECT * FROM subject_year_groups WHERE slug = :slug LIMIT 1'
        );
        $statement->execute(['slug' => $idOrSlug]);
        $row = $statement->fetch();

        return $row === false ? null : $this->hydrate($row);
    }

    public function existsBySlug(string $careerId, string $slug, ?string $excludeId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM subject_year_groups WHERE career_id = :career_id AND slug = :slug';
        $params = ['career_id' => $careerId, 'slug' => $slug];

        if ($excludeId !== null) {
            $sql .= ' AND id <> :exclude_id';
            $params['exclude_id'] = $excludeId;
        }

        $statement = $this->pdo->prepare($sql);
        $statement->execute($params);

        return (int) $statement->fetchColumn() > 0;
    }

    /**
     * @return SubjectYearGroup[]
     */
    public function findAllByCareer(string $careerId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT * FROM subject_year_groups WHERE career_id = :career_id ORDER BY seq ASC'
        );
        $statement->execute(['career_id' => $careerId]);

        return array_map([$this, 'hydrate'], $statement->fetchAll());
    }

    public function save(SubjectYearGroup $group): void
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO subject_year_groups (id, career_id, slug, name)
             VALUES (:id, :career_id, :slug, :name)
             ON DUPLICATE KEY UPDATE
                slug = VALUES(slug),
                name = VALUES(name)'
        );
        $statement->execute([
            'id' => $group->id(),
            'career_id' => $group->careerId(),
            'slug' => $group->slug(),
            'name' => $group->name(),
        ]);
    }

    public function delete(string $id): void
    {
        $statement = $this->pdo->prepare('DELETE FROM subject_year_groups WHERE id = :id');
        $statement->execute(['id' => $id]);
    }

    /**
     * @return string[]
     */
    public function findSubjectIdsByGroup(string $groupId): array
    {
        $statement = $this->pdo->prepare('SELECT id FROM subjects WHERE year_group_id = :group_id ORDER BY seq ASC');
        $statement->execute(['group_id' => $groupId]);

        return array_map('strval', $statement->fetchAll(PDO::FETCH_COLUMN));
    }

    public function clearSubjectGroup(string $groupId): void
    {
        $statement = $this->pdo->prepare(
            'UPDATE subjects SET year_group_id = NULL WHERE year_group_id = :group_id'
        );
        $statement->execute(['group_id' => $groupId]);
    }

    public function moveSubjects(string $fromGroupId, string $toGroupId): void
    {
        $statement = $this->pdo->prepare(
            'UPDATE subjects SET year_group_id = :to_group_id WHERE year_group_id = :from_group_id'
        );
        $statement->execute(['from_group_id' => $fromGroupId, 'to_group_id' => $toGroupId]);
    }

    /**
     * @param array<string, mixed> $row
     */
    private function hydrate(array $row): SubjectYearGroup
    {
        return SubjectYearGroup::fromPersistence(
            (string) $row['id'],
            (string) $row['career_id'],
            (string) $row['name'],
            (string) $row['slug']
        );
    }
}
