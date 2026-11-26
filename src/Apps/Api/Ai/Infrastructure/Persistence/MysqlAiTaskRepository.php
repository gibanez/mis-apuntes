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

    /**
     * @return AiTask[]
     */
    public function findPending(int $limit): array
    {
        $limit = max(1, min(50, $limit));
        $statement = $this->pdo->query(
            "SELECT * FROM ai_tasks WHERE status = '" . AiTask::STATUS_PENDING
            . "' ORDER BY seq ASC LIMIT " . $limit
        );

        return array_map([$this, 'hydrate'], $statement->fetchAll());
    }

    /**
     * @return AiTask[]
     */
    public function findRecent(int $limit): array
    {
        $limit = max(1, min(100, $limit));
        $statement = $this->pdo->query('SELECT * FROM ai_tasks ORDER BY seq DESC LIMIT ' . $limit);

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
