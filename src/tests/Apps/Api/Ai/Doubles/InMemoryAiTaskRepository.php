<?php

declare(strict_types=1);

namespace Gaby\Tests\Apps\Api\Ai\Doubles;

use Gaby\Apps\Api\Ai\Domain\AiTask;
use Gaby\Apps\Api\Ai\Domain\AiTaskRepositoryInterface;

final class InMemoryAiTaskRepository implements AiTaskRepositoryInterface
{
    /** @var array<string, AiTask> */
    private $tasks = [];

    /** @var callable|null */
    private $ownerForFile;

    public function __construct(?callable $ownerForFile = null)
    {
        $this->ownerForFile = $ownerForFile;
    }

    public function save(AiTask $task): void
    {
        $this->tasks[$task->id()] = clone $task;
    }

    public function findById(string $id): ?AiTask
    {
        return isset($this->tasks[$id]) ? clone $this->tasks[$id] : null;
    }

    public function claim(AiTask $task, string $now): bool
    {
        $stored = $this->findById($task->id());

        if ($stored === null || $stored->status() !== AiTask::STATUS_PENDING) {
            return false;
        }

        $this->save($task);

        return true;
    }

    public function reclaimStale(string $staleBefore, string $now): int
    {
        $reclaimed = 0;

        foreach ($this->tasks as $id => $task) {
            if ($task->status() !== AiTask::STATUS_PROCESSING) {
                continue;
            }

            $updatedAt = $task->updatedAt();

            if ($updatedAt !== null && $updatedAt >= $staleBefore) {
                continue;
            }

            $copy = clone $task;
            $copy->requeue($now);
            $this->tasks[$id] = $copy;
            $reclaimed++;
        }

        return $reclaimed;
    }

    /**
     * @return AiTask[]
     */
    public function findPending(int $limit, ?string $userId = null): array
    {
        $result = [];

        foreach ($this->tasks as $task) {
            if ($task->status() === AiTask::STATUS_PENDING && $this->belongsToUser($task, $userId)) {
                $result[] = clone $task;
            }
        }

        return array_slice($result, 0, max(1, $limit));
    }

    /**
     * @return AiTask[]
     */
    public function findRecent(int $limit, ?string $userId = null): array
    {
        $result = [];

        foreach ($this->tasks as $task) {
            if ($this->belongsToUser($task, $userId)) {
                $result[] = clone $task;
            }
        }

        return array_slice($result, 0, max(1, $limit));
    }

    public function findLatestBySubjectFile(string $subjectFileId): ?AiTask
    {
        $result = null;

        foreach ($this->tasks as $task) {
            if ($task->subjectFileId() === $subjectFileId) {
                $result = clone $task;
            }
        }

        return $result;
    }

    private function belongsToUser(AiTask $task, ?string $userId): bool
    {
        if ($userId === null || $this->ownerForFile === null) {
            return true;
        }

        return call_user_func($this->ownerForFile, $task->subjectFileId()) === $userId;
    }
}
