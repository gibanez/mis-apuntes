<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Application\UpdateSubject;

use Gaby\Apps\Api\Career\Domain\Subject;

final class UpdateSubjectCommand
{
    /** @var string */
    public $careerId;

    /** @var string */
    public $subjectId;

    /** @var string|null */
    public $yearGroupId;

    /** @var string */
    public $name;

    /** @var string|null */
    public $description;

    /** @var int|null */
    public $semester;

    /** @var int|null */
    public $credits;

    /** @var int|null */
    public $workloadHours;

    /** @var string */
    public $status;

    /** @var string|null */
    public $teacherName;

    /** @var string|null */
    public $teacherPhone;

    /** @var string|null */
    public $teacherEmail;

    /** @var array<int, array<string, mixed>> */
    public $schedules;

    /** @var string */
    public $kind;

    /** @var string|null */
    public $color;

    /** @var string|null */
    public $icon;

    /** @var bool */
    public $clearIcon;

    /**
     * @param array<int, array<string, mixed>> $schedules
     */
    public function __construct(
        string $careerId,
        string $subjectId,
        string $name,
        ?string $description,
        ?int $semester,
        ?int $credits,
        ?int $workloadHours,
        string $status,
        ?string $teacherName = null,
        ?string $teacherPhone = null,
        array $schedules = [],
        string $kind = Subject::KIND_REGULAR,
        ?string $color = null,
        ?string $yearGroupId = null,
        ?string $teacherEmail = null,
        ?string $icon = null,
        bool $clearIcon = false
    ) {
        $this->careerId = $careerId;
        $this->subjectId = $subjectId;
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
        $this->color = $color;
        $this->icon = $icon;
        $this->clearIcon = $clearIcon;
    }
}
