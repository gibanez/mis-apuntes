<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Application\DeleteSubjectReminder;

final class DeleteSubjectReminderCommand
{
    /** @var string */
    public $subjectId;

    /** @var string */
    public $reminderId;

    public function __construct(string $subjectId, string $reminderId)
    {
        $this->subjectId = $subjectId;
        $this->reminderId = $reminderId;
    }
}
