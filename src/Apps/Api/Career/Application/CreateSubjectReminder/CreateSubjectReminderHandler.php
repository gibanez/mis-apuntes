<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Application\CreateSubjectReminder;

use Gaby\Apps\Api\Career\Domain\Exception\SubjectNotFoundException;
use Gaby\Apps\Api\Career\Domain\SubjectReminder;
use Gaby\Apps\Api\Career\Domain\SubjectReminderRepositoryInterface;
use Gaby\Apps\Api\Career\Domain\SubjectRepositoryInterface;

final class CreateSubjectReminderHandler
{
    /** @var SubjectRepositoryInterface */
    private $subjects;

    /** @var SubjectReminderRepositoryInterface */
    private $reminders;

    public function __construct(
        SubjectRepositoryInterface $subjects,
        SubjectReminderRepositoryInterface $reminders
    ) {
        $this->subjects = $subjects;
        $this->reminders = $reminders;
    }

    public function handle(CreateSubjectReminderCommand $command): SubjectReminder
    {
        if ($this->subjects->findById($command->subjectId) === null) {
            throw SubjectNotFoundException::withId($command->subjectId);
        }

        $reminder = SubjectReminder::create(
            $command->subjectId,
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
