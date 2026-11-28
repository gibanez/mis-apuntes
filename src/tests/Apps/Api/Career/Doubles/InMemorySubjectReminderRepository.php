<?php

declare(strict_types=1);

namespace Gaby\Tests\Apps\Api\Career\Doubles;

use Gaby\Apps\Api\Career\Domain\SubjectReminder;
use Gaby\Apps\Api\Career\Domain\SubjectReminderRepositoryInterface;

final class InMemorySubjectReminderRepository implements SubjectReminderRepositoryInterface
{
    /** @var array<string, SubjectReminder> */
    private $reminders = [];

    public function findById(string $id): ?SubjectReminder
    {
        return isset($this->reminders[$id]) ? $this->cloneReminder($this->reminders[$id]) : null;
    }

    /**
     * @return SubjectReminder[]
     */
    public function findAllBySubject(string $subjectId): array
    {
        $result = [];

        foreach ($this->reminders as $reminder) {
            if ($reminder->belongsToSubject($subjectId)) {
                $result[] = $this->cloneReminder($reminder);
            }
        }

        usort($result, function (SubjectReminder $a, SubjectReminder $b): int {
            return strcmp($a->dueDate(), $b->dueDate());
        });

        return $result;
    }

    public function save(SubjectReminder $reminder): void
    {
        $this->reminders[$reminder->id()] = $this->cloneReminder($reminder);
    }

    public function delete(string $id): void
    {
        unset($this->reminders[$id]);
    }

    private function cloneReminder(SubjectReminder $reminder): SubjectReminder
    {
        return SubjectReminder::fromPersistence(
            $reminder->id(),
            $reminder->subjectId(),
            $reminder->type(),
            $reminder->title(),
            $reminder->description(),
            $reminder->dueDate(),
            $reminder->dueTime(),
            $reminder->grade()
        );
    }
}
