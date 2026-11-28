<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Domain;

use InvalidArgumentException;
use Ramsey\Uuid\Uuid;

/**
 * A dated event of a subject: an exam, a talk, a partial or a homework
 * delivery. It works both as a reminder before the event and as a grade
 * record afterwards, so grades stay attached to the event they belong to.
 */
final class SubjectReminder
{
    public const TYPE_EXAM = 'exam';
    public const TYPE_TALK = 'talk';
    public const TYPE_PARTIAL = 'partial';
    public const TYPE_HOMEWORK = 'homework';

    /** @var string[] */
    public const TYPES = [
        self::TYPE_EXAM,
        self::TYPE_TALK,
        self::TYPE_PARTIAL,
        self::TYPE_HOMEWORK,
    ];

    /** @var string[] Reminder types that can carry a grade. */
    public const EVALUABLE_TYPES = [
        self::TYPE_EXAM,
        self::TYPE_PARTIAL,
        self::TYPE_HOMEWORK,
    ];

    /** @var string */
    private $id;

    /** @var string */
    private $subjectId;

    /** @var string */
    private $type;

    /** @var string */
    private $title;

    /** @var string|null */
    private $description;

    /** @var string 'Y-m-d' */
    private $dueDate;

    /** @var string|null 'H:i' */
    private $dueTime;

    /** @var string|null */
    private $grade;

    private function __construct(
        string $id,
        string $subjectId,
        string $type,
        string $title,
        ?string $description,
        string $dueDate,
        ?string $dueTime,
        ?string $grade
    ) {
        $type = $this->normalizeType($type);

        $this->id = $id;
        $this->subjectId = $subjectId;
        $this->type = $type;
        $this->title = $this->normalizeTitle($title);
        $this->description = $this->normalizeDescription($description);
        $this->dueDate = $this->normalizeDueDate($dueDate);
        $this->dueTime = $this->normalizeDueTime($dueTime);
        $this->grade = $this->normalizeGrade($grade, $type);
    }

    public static function create(
        string $subjectId,
        string $type,
        string $title,
        ?string $description,
        string $dueDate,
        ?string $dueTime,
        ?string $grade = null
    ): self {
        return new self(
            Uuid::uuid4()->toString(),
            $subjectId,
            $type,
            $title,
            $description,
            $dueDate,
            $dueTime,
            $grade
        );
    }

    public static function fromPersistence(
        string $id,
        string $subjectId,
        string $type,
        string $title,
        ?string $description,
        string $dueDate,
        ?string $dueTime,
        ?string $grade = null
    ): self {
        return new self($id, $subjectId, $type, $title, $description, $dueDate, $dueTime, $grade);
    }

    public function id(): string
    {
        return $this->id;
    }

    public function subjectId(): string
    {
        return $this->subjectId;
    }

    public function type(): string
    {
        return $this->type;
    }

    public function title(): string
    {
        return $this->title;
    }

    public function description(): ?string
    {
        return $this->description;
    }

    public function dueDate(): string
    {
        return $this->dueDate;
    }

    public function dueTime(): ?string
    {
        return $this->dueTime;
    }

    public function grade(): ?string
    {
        return $this->grade;
    }

    public function belongsToSubject(string $subjectId): bool
    {
        return $this->subjectId === $subjectId;
    }

    public function isEvaluable(): bool
    {
        return in_array($this->type, self::EVALUABLE_TYPES, true);
    }

    public function updateDetails(
        string $type,
        string $title,
        ?string $description,
        string $dueDate,
        ?string $dueTime,
        ?string $grade
    ): void {
        $type = $this->normalizeType($type);

        $this->type = $type;
        $this->title = $this->normalizeTitle($title);
        $this->description = $this->normalizeDescription($description);
        $this->dueDate = $this->normalizeDueDate($dueDate);
        $this->dueTime = $this->normalizeDueTime($dueTime);
        $this->grade = $this->normalizeGrade($grade, $type);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'subjectId' => $this->subjectId,
            'type' => $this->type,
            'title' => $this->title,
            'description' => $this->description,
            'dueDate' => $this->dueDate,
            'dueTime' => $this->dueTime,
            'grade' => $this->grade,
            'evaluable' => $this->isEvaluable(),
        ];
    }

    private function normalizeType(string $type): string
    {
        $type = strtolower(trim($type));

        if (!in_array($type, self::TYPES, true)) {
            throw new InvalidArgumentException('Invalid reminder type.');
        }

        return $type;
    }

    private function normalizeTitle(string $title): string
    {
        $title = trim($title);

        if ($title === '') {
            throw new InvalidArgumentException('Reminder title is required.');
        }

        if (mb_strlen($title) > 190) {
            throw new InvalidArgumentException('Reminder title must be 190 characters or fewer.');
        }

        return $title;
    }

    private function normalizeDescription(?string $description): ?string
    {
        if ($description === null) {
            return null;
        }

        $description = trim($description);

        return $description === '' ? null : $description;
    }

    private function normalizeDueDate(string $dueDate): string
    {
        $dueDate = trim($dueDate);

        if (
            preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $dueDate, $parts) !== 1
            || !checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])
        ) {
            throw new InvalidArgumentException('Due date must be a valid date in YYYY-MM-DD format.');
        }

        return $dueDate;
    }

    private function normalizeDueTime(?string $dueTime): ?string
    {
        if ($dueTime === null) {
            return null;
        }

        $dueTime = trim($dueTime);

        if ($dueTime === '') {
            return null;
        }

        // MySQL TIME columns are returned as "HH:MM:SS"; the API uses "HH:MM".
        if (strlen($dueTime) > 5) {
            $dueTime = substr($dueTime, 0, 5);
        }

        if (preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $dueTime) !== 1) {
            throw new InvalidArgumentException('Due time must be a valid time in HH:MM format.');
        }

        return $dueTime;
    }

    private function normalizeGrade(?string $grade, string $type): ?string
    {
        if (!in_array($type, self::EVALUABLE_TYPES, true) || $grade === null) {
            return null;
        }

        $grade = trim($grade);

        if ($grade === '') {
            return null;
        }

        if (mb_strlen($grade) > 32) {
            throw new InvalidArgumentException('Grade must be 32 characters or fewer.');
        }

        return $grade;
    }
}
