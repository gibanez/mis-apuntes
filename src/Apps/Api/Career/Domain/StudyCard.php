<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Domain;

use InvalidArgumentException;
use Ramsey\Uuid\Uuid;

/**
 * A question/answer card generated from a note. Its scheduling state is owned
 * by the card; a null section/note only means the source was removed.
 */
final class StudyCard
{
    public const MAX_FRONT_LENGTH = 500;
    public const MAX_BACK_LENGTH = 20000;

    /** @var string */
    private $id;

    /** @var string */
    private $subjectId;

    /** @var string|null */
    private $sectionId;

    /** @var string|null */
    private $noteId;

    /** @var string */
    private $front;

    /** @var string */
    private $back;

    /** @var int */
    private $repetitions;

    /** @var int */
    private $intervalDays;

    /** @var string 'Y-m-d H:i:s' */
    private $nextReviewAt;

    /** @var string|null 'Y-m-d H:i:s' */
    private $lastReviewedAt;

    /** @var string 'Y-m-d H:i:s' */
    private $createdAt;

    private function __construct(
        string $id,
        string $subjectId,
        ?string $sectionId,
        ?string $noteId,
        string $front,
        string $back,
        int $repetitions,
        int $intervalDays,
        string $nextReviewAt,
        ?string $lastReviewedAt,
        string $createdAt
    ) {
        $this->id = $id;
        $this->subjectId = $subjectId;
        $this->sectionId = $sectionId;
        $this->noteId = $noteId;
        $this->front = $front;
        $this->back = $back;
        $this->repetitions = $repetitions;
        $this->intervalDays = $intervalDays;
        $this->nextReviewAt = self::normalizeDateTime($nextReviewAt, 'Next review date');
        $this->lastReviewedAt = $lastReviewedAt === null
            ? null
            : self::normalizeDateTime($lastReviewedAt, 'Last reviewed date');
        $this->createdAt = self::normalizeDateTime($createdAt, 'Creation date');
    }

    public static function create(
        string $subjectId,
        ?string $sectionId,
        ?string $noteId,
        string $front,
        string $back,
        string $now
    ): self {
        return new self(
            Uuid::uuid4()->toString(),
            $subjectId,
            self::normalizeOptionalId($sectionId),
            self::normalizeOptionalId($noteId),
            self::normalizeFront($front),
            self::normalizeBack($back),
            0,
            0,
            self::normalizeDateTime($now, 'Now'),
            null,
            self::normalizeDateTime($now, 'Now')
        );
    }

    /**
     * @param array<string, mixed> $schedule from StudyCardSchedule::review()
     */
    public static function fromPersistence(
        string $id,
        string $subjectId,
        ?string $sectionId,
        ?string $noteId,
        string $front,
        string $back,
        int $repetitions,
        int $intervalDays,
        string $nextReviewAt,
        ?string $lastReviewedAt,
        string $createdAt
    ): self {
        return new self(
            $id,
            $subjectId,
            self::normalizeOptionalId($sectionId),
            self::normalizeOptionalId($noteId),
            self::normalizeFront($front),
            self::normalizeBack($back),
            max(0, $repetitions),
            max(0, $intervalDays),
            $nextReviewAt,
            $lastReviewedAt,
            $createdAt
        );
    }

    public function id(): string
    {
        return $this->id;
    }

    public function subjectId(): string
    {
        return $this->subjectId;
    }

    public function sectionId(): ?string
    {
        return $this->sectionId;
    }

    public function noteId(): ?string
    {
        return $this->noteId;
    }

    public function front(): string
    {
        return $this->front;
    }

    public function back(): string
    {
        return $this->back;
    }

    public function repetitions(): int
    {
        return $this->repetitions;
    }

    public function intervalDays(): int
    {
        return $this->intervalDays;
    }

    public function nextReviewAt(): string
    {
        return $this->nextReviewAt;
    }

    public function lastReviewedAt(): ?string
    {
        return $this->lastReviewedAt;
    }

    public function createdAt(): string
    {
        return $this->createdAt;
    }

    public function belongsToSubject(string $subjectId): bool
    {
        return $this->subjectId === $subjectId;
    }

    public function isDue(string $now): bool
    {
        return strtotime($this->nextReviewAt) <= strtotime($now);
    }

    /**
     * @param array<string, mixed> $schedule
     */
    public function applyReview(array $schedule): void
    {
        $this->repetitions = (int) $schedule['repetitions'];
        $this->intervalDays = (int) $schedule['intervalDays'];
        $this->nextReviewAt = self::normalizeDateTime($schedule['nextReviewAt'], 'Next review date');
        $this->lastReviewedAt = self::normalizeDateTime($schedule['lastReviewedAt'], 'Last reviewed date');
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'subjectId' => $this->subjectId,
            'sectionId' => $this->sectionId,
            'noteId' => $this->noteId,
            'front' => $this->front,
            'back' => $this->back,
            'repetitions' => $this->repetitions,
            'intervalDays' => $this->intervalDays,
            'nextReviewAt' => $this->nextReviewAt,
            'lastReviewedAt' => $this->lastReviewedAt,
            'createdAt' => $this->createdAt,
        ];
    }

    private static function normalizeFront(string $front): string
    {
        $front = trim($front);

        if ($front === '') {
            throw new InvalidArgumentException('Card front is required.');
        }

        if (mb_strlen($front) > self::MAX_FRONT_LENGTH) {
            throw new InvalidArgumentException('Card front must be 500 characters or fewer.');
        }

        return $front;
    }

    private static function normalizeBack(string $back): string
    {
        $back = trim($back);

        if ($back === '') {
            throw new InvalidArgumentException('Card back is required.');
        }

        if (mb_strlen($back) > self::MAX_BACK_LENGTH) {
            throw new InvalidArgumentException('Card back must be 20000 characters or fewer.');
        }

        return $back;
    }

    private static function normalizeOptionalId(?string $id): ?string
    {
        if ($id === null || trim($id) === '') {
            return null;
        }

        return trim($id);
    }

    private static function normalizeDateTime(string $value, string $label): string
    {
        $value = trim($value);
        $date = \DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $value);

        if ($date === false || $date->format('Y-m-d H:i:s') !== $value) {
            throw new InvalidArgumentException($label . ' must be a valid date in Y-m-d H:i:s format.');
        }

        return $value;
    }
}
