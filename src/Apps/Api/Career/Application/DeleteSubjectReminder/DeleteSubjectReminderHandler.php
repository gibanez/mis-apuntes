<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Application\DeleteSubjectReminder;

use Gaby\Apps\Api\Career\Domain\Exception\SubjectReminderNotFoundException;
use Gaby\Apps\Api\Career\Domain\SubjectReminderRepositoryInterface;

final class DeleteSubjectReminderHandler
{
    /** @var SubjectReminderRepositoryInterface */
    private $reminders;

    public function __construct(SubjectReminderRepositoryInterface $reminders)
    {
        $this->reminders = $reminders;
    }

    public function handle(DeleteSubjectReminderCommand $command): void
    {
        $reminder = $this->reminders->findById($command->reminderId);

        if ($reminder === null || !$reminder->belongsToSubject($command->subjectId)) {
            throw SubjectReminderNotFoundException::withIdForSubject(
                $command->reminderId,
                $command->subjectId
            );
        }

        $this->reminders->delete($command->reminderId);
    }
}
