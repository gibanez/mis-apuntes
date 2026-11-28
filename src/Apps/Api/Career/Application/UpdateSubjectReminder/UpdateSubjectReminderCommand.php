<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Application\UpdateSubjectReminder;

final class UpdateSubjectReminderCommand
{
    /** @var string */
    public $subjectId;

    /** @var string */
    public $reminderId;

    /** @var string */
    public $type;

    /** @var string */
    public $title;

    /** @var string|null */
    public $description;

    /** @var string 'Y-m-d' */
    public $dueDate;

    /** @var string|null 'H:i' */
    public $dueTime;

    /** @var string|null */
    public $grade;

    public function __construct(
        string $subjectId,
        string $reminderId,
        string $type,
        string $title,
        ?string $description,
        string $dueDate,
        ?string $dueTime,
        ?string $grade = null
    ) {
        $this->subjectId = $subjectId;
        $this->reminderId = $reminderId;
        $this->type = $type;
        $this->title = $title;
        $this->description = $description;
        $this->dueDate = $dueDate;
        $this->dueTime = $dueTime;
        $this->grade = $grade;
    }
}
