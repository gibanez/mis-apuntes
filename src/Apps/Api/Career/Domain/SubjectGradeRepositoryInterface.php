<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Domain;

interface SubjectGradeRepositoryInterface
{
    public function findById(string $id): ?SubjectGrade;

    /**
     * @return SubjectGrade[]
     */
    public function findAllBySubject(string $subjectId): array;

    public function save(SubjectGrade $grade): void;

    public function delete(string $id): void;
}
