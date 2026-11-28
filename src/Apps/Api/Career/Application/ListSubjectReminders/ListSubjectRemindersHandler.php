<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Application\ListSubjectReminders;

use Gaby\Apps\Api\Career\Domain\Exception\SubjectNotFoundException;
use Gaby\Apps\Api\Career\Domain\SubjectReminder;
use Gaby\Apps\Api\Career\Domain\SubjectReminderRepositoryInterface;
use Gaby\Apps\Api\Career\Domain\SubjectRepositoryInterface;

final class ListSubjectRemindersHandler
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

    /**
     * @return SubjectReminder[]
     */
    public function handle(ListSubjectRemindersQuery $query): array
    {
        if ($this->subjects->findById($query->subjectId) === null) {
            throw SubjectNotFoundException::withId($query->subjectId);
        }

        return $this->reminders->findAllBySubject($query->subjectId);
    }
}
