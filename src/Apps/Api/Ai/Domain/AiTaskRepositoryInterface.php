<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Ai\Domain;

interface AiTaskRepositoryInterface
{
    public function save(AiTask $task): void;

    public function findById(string $id): ?AiTask;

    /**
     * Claims a pending task by moving it to processing. Returns false when
     * another worker got it first. The task is already marked by the caller.
     */
    public function claim(AiTask $task, string $now): bool;

    /**
     * @return AiTask[]
     */
    public function findPending(int $limit): array;

    /**
     * @return AiTask[]
     */
    public function findRecent(int $limit): array;

    public function findLatestBySubjectFile(string $subjectFileId): ?AiTask;
}
