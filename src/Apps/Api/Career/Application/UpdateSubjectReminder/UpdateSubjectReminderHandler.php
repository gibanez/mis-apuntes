<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Application\UpdateSubjectReminder;

use Gaby\Apps\Api\Career\Domain\Exception\SubjectReminderNotFoundException;
use Gaby\Apps\Api\Career\Domain\SubjectReminder;
use Gaby\Apps\Api\Career\Domain\SubjectReminderRepositoryInterface;

final class UpdateSubjectReminderHandler
{
    /** @var SubjectReminderRepositoryInterface */
    private $reminders;

    public function __construct(SubjectReminderRepositoryInterface $reminders)
    {
        $this->reminders = $reminders;
    }

    public function handle(UpdateSubjectReminderCommand $command): SubjectReminder
    {
        $reminder = $this->reminders->findById($command->reminderId);

        if ($reminder === null || !$reminder->belongsToSubject($command->subjectId)) {
            throw SubjectReminderNotFoundException::withIdForSubject(
                $command->reminderId,
                $command->subjectId
            );
        }

        $reminder->updateDetails(
            $command->type,
            $command->title,
            $command->description,
            $command->dueDate,
            $command->dueTime,
            $command->grade
        );
        $this->reminders->save($reminder);

        return $reminder;
    }
}
