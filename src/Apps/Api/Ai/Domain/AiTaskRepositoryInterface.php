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
     * Returns tasks stuck in processing before `$staleBefore` to pending so a
     * crashed worker does not leave a file without transcription forever.
     * Returns the number of tasks moved back.
     */
    public function reclaimStale(string $staleBefore, string $now): int;

    /**
     * A user id restricts the queue to that user's files. Workers may omit it.
     *
     * @return AiTask[]
     */
    public function findPending(int $limit, ?string $userId = null): array;

    /**
     * A user id restricts the listing to that user's files.
     *
     * @return AiTask[]
     */
    public function findRecent(int $limit, ?string $userId = null): array;

    public function findLatestBySubjectFile(string $subjectFileId): ?AiTask;
}
