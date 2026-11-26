<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Domain;

use Gaby\Apps\Api\Career\Domain\Exception\InvalidScheduleException;
use Ramsey\Uuid\Uuid;

final class Subject
{
    public const STATUS_ACTIVE = 'active';
    public const STATUS_INACTIVE = 'inactive';

    public const KIND_PROMOTIONAL = 'promotional';
    public const KIND_REGULAR = 'regular';

    /** @var string */
    private $id;

    /** @var string */
    private $careerId;

    /** @var string */
    private $name;

    /** @var string|null */
    private $description;

    /** @var int|null */
    private $semester;

    /** @var int|null */
    private $credits;

    /** @var int|null */
    private $workloadHours;

    /** @var string */
    private $status;

    /** @var string|null */
    private $teacherName;

    /** @var string|null */
    private $teacherPhone;

    /** @var SubjectSchedule[] */
    private $schedules;

    /** @var string */
    private $kind;

    /**
     * @param SubjectSchedule[] $schedules
     */
    private function __construct(
        string $id,
        string $careerId,
        string $name,
        ?string $description,
        ?int $semester,
        ?int $credits,
        ?int $workloadHours,
        string $status,
        ?string $teacherName,
        ?string $teacherPhone,
        array $schedules,
        string $kind
    ) {
        $this->id = $id;
        $this->careerId = $careerId;
        $this->name = $name;
        $this->description = $description;
        $this->semester = $semester;
        $this->credits = $credits;
        $this->workloadHours = $workloadHours;
        $this->status = $status;
        $this->teacherName = $teacherName;
        $this->teacherPhone = $teacherPhone;
        $this->schedules = $schedules;
        $this->kind = $kind;
    }

    /**
     * @param array<int, array<string, mixed>> $scheduleRows
     */
    public static function create(
        string $careerId,
        string $name,
        ?string $description = null,
        ?int $semester = null,
        ?int $credits = null,
        ?int $workloadHours = null,
        string $status = self::STATUS_ACTIVE,
        ?string $teacherName = null,
        ?string $teacherPhone = null,
        array $scheduleRows = [],
        string $kind = self::KIND_REGULAR
    ): self {
        $id = Uuid::uuid4()->toString();

        return new self(
            $id,
            $careerId,
            $name,
            $description,
            $semester,
            $credits,
            $workloadHours,
            $status,
            $teacherName,
            $teacherPhone,
            self::buildSchedules($id, $scheduleRows, false),
            $kind
        );
    }

    /**
     * @param array<int, array<string, mixed>> $scheduleRows
     */
    public static function fromPersistence(
        string $id,
        string $careerId,
        string $name,
        ?string $description,
        ?int $semester,
        ?int $credits,
        ?int $workloadHours,
        string $status,
        ?string $teacherName = null,
        ?string $teacherPhone = null,
        array $scheduleRows = [],
        string $kind = self::KIND_REGULAR
    ): self {
        return new self(
            $id,
            $careerId,
            $name,
            $description,
            $semester,
            $credits,
            $workloadHours,
            $status,
            $teacherName,
            $teacherPhone,
            self::buildSchedules($id, $scheduleRows, true),
            $kind
        );
    }

    public function id(): string
    {
        return $this->id;
    }

    public function careerId(): string
    {
        return $this->careerId;
    }

    public function name(): string
    {
        return $this->name;
    }

    public function description(): ?string
    {
        return $this->description;
    }

    public function semester(): ?int
    {
        return $this->semester;
    }

    public function credits(): ?int
    {
        return $this->credits;
    }

    public function workloadHours(): ?int
    {
        return $this->workloadHours;
    }

    public function status(): string
    {
        return $this->status;
    }

    public function kind(): string
    {
        return $this->kind;
    }

    public function isPromotional(): bool
    {
        return $this->kind === self::KIND_PROMOTIONAL;
    }

    public function teacherName(): ?string
    {
        return $this->teacherName;
    }

    public function teacherPhone(): ?string
    {
        return $this->teacherPhone;
    }

    /**
     * @return SubjectSchedule[]
     */
    public function schedules(): array
    {
        return $this->schedules;
    }

    public function hasSchedule(): bool
    {
        return count($this->schedules) > 0;
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    public function belongsToCareer(string $careerId): bool
    {
        return $this->careerId === $careerId;
    }

    /**
     * @param array<int, array<string, mixed>> $scheduleRows
     */
    public function updateDetails(
        string $name,
        ?string $description,
        ?int $semester,
        ?int $credits,
        ?int $workloadHours,
        string $status,
        ?string $teacherName = null,
        ?string $teacherPhone = null,
        array $scheduleRows = [],
        string $kind = self::KIND_REGULAR
    ): void {
        $this->name = $name;
        $this->description = $description;
        $this->semester = $semester;
        $this->credits = $credits;
        $this->workloadHours = $workloadHours;
        $this->status = $status;
        $this->teacherName = $teacherName;
        $this->teacherPhone = $teacherPhone;
        $this->schedules = self::buildSchedules($this->id, $scheduleRows, false);
        $this->kind = $kind;
    }

    public function activate(): void
    {
        $this->status = self::STATUS_ACTIVE;
    }

    public function deactivate(): void
    {
        $this->status = self::STATUS_INACTIVE;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'careerId' => $this->careerId,
            'name' => $this->name,
            'description' => $this->description,
            'semester' => $this->semester,
            'credits' => $this->credits,
            'workloadHours' => $this->workloadHours,
            'status' => $this->status,
            'kind' => $this->kind,
            'teacherName' => $this->teacherName,
            'teacherPhone' => $this->teacherPhone,
            'schedules' => array_map(function (SubjectSchedule $schedule): array {
                return $schedule->toArray();
            }, $this->schedules),
        ];
    }

    /**
     * @param array<int, array<string, mixed>> $rows
     * @return SubjectSchedule[]
     */
    private static function buildSchedules(string $subjectId, array $rows, bool $fromPersistence): array
    {
        $schedules = [];

        foreach ($rows as $row) {
            if (!is_array($row)) {
                throw InvalidScheduleException::incomplete();
            }

            $weekday = isset($row['weekday']) ? (string) $row['weekday'] : '';
            $startTime = isset($row['startTime']) ? (string) $row['startTime'] : '';
            $endTime = isset($row['endTime']) ? (string) $row['endTime'] : '';

            if ($weekday === '' && $startTime === '' && $endTime === '') {
                continue;
            }

            if ($weekday === '' || $startTime === '' || $endTime === '') {
                throw InvalidScheduleException::incomplete();
            }

            $schedules[] = $fromPersistence
                ? SubjectSchedule::fromPersistence(
                    isset($row['id']) ? (string) $row['id'] : '',
                    $subjectId,
                    $weekday,
                    $startTime,
                    $endTime
                )
                : SubjectSchedule::create($subjectId, $weekday, $startTime, $endTime);
        }

        return $schedules;
    }
}
