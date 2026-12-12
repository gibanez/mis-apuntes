<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Ai\Domain;

use Ramsey\Uuid\Uuid;

/**
 * A unit of background work. Tasks are created in the upload flow and picked
 * up by the CLI worker or by the protected HTTP endpoint.
 */
final class AiTask
{
    public const TYPE_FILE_MARKDOWN = 'file_markdown';

    public const STATUS_PENDING = 'pending';
    public const STATUS_PROCESSING = 'processing';
    public const STATUS_DONE = 'done';
    public const STATUS_FAILED = 'failed';

    /** @var string */
    private $id;

    /** @var string */
    private $type;

    /** @var string */
    private $subjectFileId;

    /** @var string */
    private $status;

    /** @var int */
    private $attempts;

    /** @var string|null */
    private $lastError;

    /** @var string */
    private $createdAt;

    /** @var string|null */
    private $updatedAt;

    private function __construct(
        string $id,
        string $type,
        string $subjectFileId,
        string $status,
        int $attempts,
        ?string $lastError,
        string $createdAt,
        ?string $updatedAt
    ) {
        $this->id = $id;
        $this->type = $type;
        $this->subjectFileId = $subjectFileId;
        $this->status = $status;
        $this->attempts = $attempts;
        $this->lastError = $lastError;
        $this->createdAt = $createdAt;
        $this->updatedAt = $updatedAt;
    }

    public static function create(string $type, string $subjectFileId, string $now): self
    {
        return new self(
            Uuid::uuid4()->toString(),
            $type,
            $subjectFileId,
            self::STATUS_PENDING,
            0,
            null,
            $now,
            null
        );
    }

    public static function fromPersistence(
        string $id,
        string $type,
        string $subjectFileId,
        string $status,
        int $attempts,
        ?string $lastError,
        string $createdAt,
        ?string $updatedAt
    ): self {
        return new self(
            $id,
            $type,
            $subjectFileId,
            $status,
            $attempts,
            $lastError,
            $createdAt,
            $updatedAt
        );
    }

    public function id(): string
    {
        return $this->id;
    }

    public function type(): string
    {
        return $this->type;
    }

    public function subjectFileId(): string
    {
        return $this->subjectFileId;
    }

    public function status(): string
    {
        return $this->status;
    }

    public function attempts(): int
    {
        return $this->attempts;
    }

    public function lastError(): ?string
    {
        return $this->lastError;
    }

    public function createdAt(): string
    {
        return $this->createdAt;
    }

    public function updatedAt(): ?string
    {
        return $this->updatedAt;
    }

    public function markProcessing(string $now): void
    {
        $this->status = self::STATUS_PROCESSING;
        $this->attempts++;
        $this->updatedAt = $now;
    }

    /**
     * Returns an abandoned processing task to the queue (its worker died or
     * timed out) without losing the attempt count.
     */
    public function requeue(string $now): void
    {
        $this->status = self::STATUS_PENDING;
        $this->updatedAt = $now;
    }

    public function markDone(string $now): void
    {
        $this->status = self::STATUS_DONE;
        $this->lastError = null;
        $this->updatedAt = $now;
    }

    public function markFailed(string $error, string $now): void
    {
        $this->status = self::STATUS_FAILED;
        $this->lastError = $error;
        $this->updatedAt = $now;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type,
            'subjectFileId' => $this->subjectFileId,
            'status' => $this->status,
            'attempts' => $this->attempts,
            'lastError' => $this->lastError,
            'createdAt' => $this->createdAt,
            'updatedAt' => $this->updatedAt,
        ];
    }
}
