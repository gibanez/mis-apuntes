<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Domain;

interface SubjectReminderRepositoryInterface
{
    public function findById(string $id): ?SubjectReminder;

    /**
     * @return SubjectReminder[]
     */
    public function findAllBySubject(string $subjectId): array;

    public function save(SubjectReminder $reminder): void;

    public function delete(string $id): void;
}
