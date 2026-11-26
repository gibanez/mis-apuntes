<?php

declare(strict_types=1);

namespace Gaby\Tests\Apps\Api\Ai\Doubles;

use Gaby\Apps\Api\Ai\Domain\AiTask;
use Gaby\Apps\Api\Ai\Domain\AiTaskRepositoryInterface;

final class InMemoryAiTaskRepository implements AiTaskRepositoryInterface
{
    /** @var array<string, AiTask> */
    private $tasks = [];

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

    /**
     * @return AiTask[]
     */
    public function findPending(int $limit): array
    {
        $result = [];

        foreach ($this->tasks as $task) {
            if ($task->status() === AiTask::STATUS_PENDING) {
                $result[] = clone $task;
            }
        }

        return array_slice($result, 0, max(1, $limit));
    }

    /**
     * @return AiTask[]
     */
    public function findRecent(int $limit): array
    {
        return array_slice(array_map(function (AiTask $task): AiTask {
            return clone $task;
        }, array_values($this->tasks)), 0, max(1, $limit));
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
}
