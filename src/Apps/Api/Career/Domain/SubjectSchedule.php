<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Domain;

use Gaby\Apps\Api\Career\Domain\Exception\InvalidScheduleException;
use Ramsey\Uuid\Uuid;

/**
 * One weekly class slot of a subject. Several of these can hang off the same
 * subject, so it lives in its own table with a cascade FK.
 */
final class SubjectSchedule
{
    public const WEEKDAY_MONDAY = 'monday';
    public const WEEKDAY_TUESDAY = 'tuesday';
    public const WEEKDAY_WEDNESDAY = 'wednesday';
    public const WEEKDAY_THURSDAY = 'thursday';
    public const WEEKDAY_FRIDAY = 'friday';
    public const WEEKDAY_SATURDAY = 'saturday';
    public const WEEKDAY_SUNDAY = 'sunday';

    /** @var string[] Ordered exactly as shown in the weekly schedule. */
    public const WEEKDAYS = [
        self::WEEKDAY_MONDAY,
        self::WEEKDAY_TUESDAY,
        self::WEEKDAY_WEDNESDAY,
        self::WEEKDAY_THURSDAY,
        self::WEEKDAY_FRIDAY,
        self::WEEKDAY_SATURDAY,
        self::WEEKDAY_SUNDAY,
    ];

    /** @var string */
    private $id;

    /** @var string */
    private $subjectId;

    /** @var string */
    private $weekday;

    /** @var string 'H:i' */
    private $startTime;

    /** @var string 'H:i' */
    private $endTime;

    private function __construct(
        string $id,
        string $subjectId,
        string $weekday,
        string $startTime,
        string $endTime
    ) {
        $weekday = strtolower(trim($weekday));
        $startTime = $this->normalizeTime($startTime);
        $endTime = $this->normalizeTime($endTime);

        if (!in_array($weekday, self::WEEKDAYS, true)) {
            throw InvalidScheduleException::invalidWeekday($weekday);
        }

        if (preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $startTime) !== 1) {
            throw InvalidScheduleException::invalidTime('start time');
        }

        if (preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $endTime) !== 1) {
            throw InvalidScheduleException::invalidTime('end time');
        }

        if ($endTime <= $startTime) {
            throw InvalidScheduleException::endBeforeStart();
        }

        $this->id = $id;
        $this->subjectId = $subjectId;
        $this->weekday = $weekday;
        $this->startTime = $startTime;
        $this->endTime = $endTime;
    }

    public static function create(
        string $subjectId,
        string $weekday,
        string $startTime,
        string $endTime
    ): self {
        return new self(Uuid::uuid4()->toString(), $subjectId, $weekday, $startTime, $endTime);
    }

    public static function fromPersistence(
        string $id,
        string $subjectId,
        string $weekday,
        string $startTime,
        string $endTime
    ): self {
        return new self($id, $subjectId, $weekday, $startTime, $endTime);
    }

    public function id(): string
    {
        return $this->id;
    }

    public function subjectId(): string
    {
        return $this->subjectId;
    }

    public function weekday(): string
    {
        return $this->weekday;
    }

    public function startTime(): string
    {
        return $this->startTime;
    }

    public function endTime(): string
    {
        return $this->endTime;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'subjectId' => $this->subjectId,
            'weekday' => $this->weekday,
            'startTime' => $this->startTime,
            'endTime' => $this->endTime,
        ];
    }

    private function normalizeTime(string $time): string
    {
        $time = trim($time);

        // MySQL TIME columns are returned as "HH:MM:SS"; the API uses "HH:MM".
        return strlen($time) > 5 ? substr($time, 0, 5) : $time;
    }
}
