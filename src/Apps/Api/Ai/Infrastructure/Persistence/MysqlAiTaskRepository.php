<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Ai\Infrastructure\Persistence;

use Gaby\Apps\Api\Ai\Domain\AiTask;
use Gaby\Apps\Api\Ai\Domain\AiTaskRepositoryInterface;
use PDO;

final class MysqlAiTaskRepository implements AiTaskRepositoryInterface
{
    /** @var PDO */
    private $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function save(AiTask $task): void
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO ai_tasks
                (id, type, subject_file_id, status, attempts, last_error, created_at, updated_at)
             VALUES
                (:id, :type, :subject_file_id, :status, :attempts, :last_error, :created_at, :updated_at)
             ON DUPLICATE KEY UPDATE
                status = VALUES(status),
                attempts = VALUES(attempts),
                last_error = VALUES(last_error),
                updated_at = VALUES(updated_at)'
        );

        $statement->execute([
            'id' => $task->id(),
            'type' => $task->type(),
            'subject_file_id' => $task->subjectFileId(),
            'status' => $task->status(),
            'attempts' => $task->attempts(),
            'last_error' => $task->lastError(),
            'created_at' => $task->createdAt(),
            'updated_at' => $task->updatedAt(),
        ]);
    }

    public function findById(string $id): ?AiTask
    {
        $statement = $this->pdo->prepare('SELECT * FROM ai_tasks WHERE id = :id');
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();

        return $row === false ? null : $this->hydrate($row);
    }

    public function claim(AiTask $task, string $now): bool
    {
        $statement = $this->pdo->prepare(
            'UPDATE ai_tasks
                SET status = :status, attempts = :attempts, updated_at = :updated_at
              WHERE id = :id AND status = :expected_status'
        );
        $statement->execute([
            'status' => $task->status(),
            'attempts' => $task->attempts(),
            'updated_at' => $now,
            'id' => $task->id(),
            'expected_status' => AiTask::STATUS_PENDING,
        ]);

        return $statement->rowCount() > 0;
    }

    public function reclaimStale(string $staleBefore, string $now): int
    {
        $statement = $this->pdo->prepare(
            'UPDATE ai_tasks
                SET status = :pending_status, updated_at = :updated_at
              WHERE status = :processing_status
                AND (updated_at IS NULL OR updated_at < :stale_before)'
        );
        $statement->execute([
            'pending_status' => AiTask::STATUS_PENDING,
            'updated_at' => $now,
            'processing_status' => AiTask::STATUS_PROCESSING,
            'stale_before' => $staleBefore,
        ]);

        return $statement->rowCount();
    }

    /**
     * @return AiTask[]
     */
    public function findPending(int $limit, ?string $userId = null): array
    {
        $limit = max(1, min(50, $limit));
        $parameters = [':status' => AiTask::STATUS_PENDING];
        $where = ' WHERE t.status = :status';

        if ($userId !== null) {
            $where .= ' AND c.user_id = :user_id';
            $parameters[':user_id'] = $userId;
        }

        $statement = $this->pdo->prepare(
            'SELECT t.* FROM ai_tasks t' . $this->ownerJoin($userId) . $where . ' ORDER BY t.seq ASC LIMIT :limit'
        );
        $this->bind($statement, $parameters, $limit);

        return array_map([$this, 'hydrate'], $statement->fetchAll());
    }

    /**
     * @return AiTask[]
     */
    public function findRecent(int $limit, ?string $userId = null): array
    {
        $limit = max(1, min(100, $limit));
        $parameters = [];
        $where = '';

        if ($userId !== null) {
            $where = ' WHERE c.user_id = :user_id';
            $parameters[':user_id'] = $userId;
        }

        $statement = $this->pdo->prepare(
            'SELECT t.* FROM ai_tasks t' . $this->ownerJoin($userId) . $where . ' ORDER BY t.seq DESC LIMIT :limit'
        );
        $this->bind($statement, $parameters, $limit);

        return array_map([$this, 'hydrate'], $statement->fetchAll());
    }

    public function findLatestBySubjectFile(string $subjectFileId): ?AiTask
    {
        $statement = $this->pdo->prepare(
            'SELECT * FROM ai_tasks WHERE subject_file_id = :subject_file_id ORDER BY seq DESC LIMIT 1'
        );
        $statement->execute(['subject_file_id' => $subjectFileId]);
        $row = $statement->fetch();

        return $row === false ? null : $this->hydrate($row);
    }

    private function ownerJoin(?string $userId): string
    {
        if ($userId === null) {
            return '';
        }

        return ' INNER JOIN subject_files f ON f.id = t.subject_file_id'
            . ' INNER JOIN subjects s ON s.id = f.subject_id'
            . ' INNER JOIN careers c ON c.id = s.career_id';
    }

    /**
     * @param array<string, string> $parameters
     */
    private function bind(\PDOStatement $statement, array $parameters, int $limit): void
    {
        foreach ($parameters as $name => $value) {
            $statement->bindValue($name, $value);
        }
        $statement->bindValue(':limit', $limit, PDO::PARAM_INT);
        $statement->execute();
    }

    /**
     * @param array<string, mixed> $row
     */
    private function hydrate(array $row): AiTask
    {
        return AiTask::fromPersistence(
            (string) $row['id'],
            (string) $row['type'],
            (string) $row['subject_file_id'],
            (string) $row['status'],
            (int) $row['attempts'],
            isset($row['last_error']) && $row['last_error'] !== null ? (string) $row['last_error'] : null,
            (string) $row['created_at'],
            isset($row['updated_at']) && $row['updated_at'] !== null ? (string) $row['updated_at'] : null
        );
    }
}
