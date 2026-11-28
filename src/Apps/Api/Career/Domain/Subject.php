<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Domain;

use Gaby\Apps\Api\Career\Domain\Exception\InvalidScheduleException;
use InvalidArgumentException;
use Ramsey\Uuid\Uuid;

final class Subject
{
    public const STATUS_ACTIVE = 'active';
    public const STATUS_INACTIVE = 'inactive';

    public const KIND_PROMOTIONAL = 'promotional';
    public const KIND_REGULAR = 'regular';

    public const DEFAULT_COLOR = '#409EFF';

    /** @var string */
    private $id;

    /** @var string */
    private $slug;

    /** @var string */
    private $careerId;

    /** @var string|null */
    private $yearGroupId;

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

    /** @var string|null */
    private $teacherEmail;

    /** @var SubjectSchedule[] */
    private $schedules;

    /** @var string */
    private $kind;

    /** @var string Hex colour used to highlight the subject in the panel. */
    private $color;

    /** @var string|null Free-form icon (usually an emoji) shown next to the subject. */
    private $icon;

    /** @var string|null Relative path of the single cover image of the subject. */
    private $imagePath;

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
        ?string $teacherEmail,
        array $schedules,
        string $kind,
        ?string $color = null,
        ?string $slug = null,
        ?string $yearGroupId = null,
        ?string $icon = null,
        ?string $imagePath = null
    ) {
        $this->id = $id;
        $this->slug = $slug === null ? Slug::fromName($name) : Slug::fromName($slug);
        $this->careerId = $careerId;
        $this->yearGroupId = $yearGroupId;
        $this->name = $name;
        $this->description = $description;
        $this->semester = $semester;
        $this->credits = $credits;
        $this->workloadHours = $workloadHours;
        $this->status = $status;
        $this->teacherName = $teacherName;
        $this->teacherPhone = $teacherPhone;
        $this->teacherEmail = $teacherEmail;
        $this->schedules = $schedules;
        $this->kind = $kind;
        $this->color = self::normalizeColor($color);
        $this->icon = self::normalizeIcon($icon);
        $this->imagePath = $imagePath;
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
        string $kind = self::KIND_REGULAR,
        ?string $color = null,
        ?string $slug = null,
        ?string $yearGroupId = null,
        ?string $teacherEmail = null,
        ?string $icon = null,
        ?string $imagePath = null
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
            $teacherEmail,
            self::buildSchedules($id, $scheduleRows, false),
            $kind,
            $color,
            $slug,
            $yearGroupId,
            $icon,
            $imagePath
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
        string $kind = self::KIND_REGULAR,
        ?string $color = null,
        ?string $slug = null,
        ?string $yearGroupId = null,
        ?string $teacherEmail = null,
        ?string $icon = null,
        ?string $imagePath = null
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
            $teacherEmail,
            self::buildSchedules($id, $scheduleRows, true),
            $kind,
            $color,
            $slug,
            $yearGroupId,
            $icon,
            $imagePath
        );
    }

    public function id(): string
    {
        return $this->id;
    }

    public function slug(): string
    {
        return $this->slug;
    }

    public function careerId(): string
    {
        return $this->careerId;
    }

    public function yearGroupId(): ?string
    {
        return $this->yearGroupId;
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

    public function color(): string
    {
        return $this->color;
    }

    public function icon(): ?string
    {
        return $this->icon;
    }

    public function imagePath(): ?string
    {
        return $this->imagePath;
    }

    public function imageUrl(): ?string
    {
        return $this->imagePath === null
            ? null
            : '/api/subjects/' . $this->slug . '/image';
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

    public function teacherEmail(): ?string
    {
        return $this->teacherEmail;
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
        string $kind = self::KIND_REGULAR,
        ?string $color = null,
        ?string $yearGroupId = null,
        ?string $teacherEmail = null,
        ?string $icon = null,
        bool $clearIcon = false
    ): void {
        $this->name = $name;
        $this->description = $description;
        $this->semester = $semester;
        $this->credits = $credits;
        $this->workloadHours = $workloadHours;
        $this->status = $status;
        $this->teacherName = $teacherName;
        $this->teacherPhone = $teacherPhone;
        $this->teacherEmail = $teacherEmail;
        $this->schedules = self::buildSchedules($this->id, $scheduleRows, false);
        $this->kind = $kind;
        $this->yearGroupId = $yearGroupId;

        if ($color !== null) {
            $this->color = self::normalizeColor($color);
        }

        if ($clearIcon) {
            $this->icon = null;
        } elseif ($icon !== null) {
            $this->icon = self::normalizeIcon($icon);
        }
    }

    /**
     * Replaces the single cover image. A null path removes it.
     */
    public function replaceImage(?string $path): void
    {
        if ($path !== null && strpos($path, 'media/subjects/') !== 0) {
            throw new InvalidArgumentException('Invalid subject image path.');
        }

        $this->imagePath = $path;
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
            'slug' => $this->slug,
            'careerId' => $this->careerId,
            'yearGroupId' => $this->yearGroupId,
            'name' => $this->name,
            'description' => $this->description,
            'semester' => $this->semester,
            'credits' => $this->credits,
            'workloadHours' => $this->workloadHours,
            'status' => $this->status,
            'kind' => $this->kind,
            'color' => $this->color,
            'icon' => $this->icon,
            'imageUrl' => $this->imageUrl(),
            'teacherName' => $this->teacherName,
            'teacherPhone' => $this->teacherPhone,
            'teacherEmail' => $this->teacherEmail,
            'schedules' => array_map(function (SubjectSchedule $schedule): array {
                return $schedule->toArray();
            }, $this->schedules),
        ];
    }

    private static function normalizeColor(?string $color): string
    {
        if ($color === null || trim($color) === '') {
            return self::DEFAULT_COLOR;
        }

        $value = strtolower(trim($color));

        if (!preg_match('/^#(?:[0-9a-f]{3}|[0-9a-f]{6})$/', $value)) {
            throw new InvalidArgumentException('Invalid subject color. Use #RGB or #RRGGBB.');
        }

        return $value;
    }

    /**
     * Icons are free text (usually one or more emojis). At most 32 Unicode
     * characters are kept so the value always fits in the database column.
     */
    public static function normalizeIcon(?string $icon): ?string
    {
        if ($icon === null) {
            return null;
        }

        $value = trim($icon);

        if ($value === '') {
            return null;
        }

        $characters = preg_split('//u', $value, -1, PREG_SPLIT_NO_EMPTY);

        if ($characters === false || count($characters) > 32) {
            throw new InvalidArgumentException('Subject icon must be at most 32 characters.');
        }

        return $value;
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
