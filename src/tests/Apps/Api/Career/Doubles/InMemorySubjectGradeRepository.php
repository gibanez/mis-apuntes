<?php

declare(strict_types=1);

namespace Gaby\Tests\Apps\Api\Career\Doubles;

use Gaby\Apps\Api\Career\Domain\SubjectGrade;
use Gaby\Apps\Api\Career\Domain\SubjectGradeRepositoryInterface;

final class InMemorySubjectGradeRepository implements SubjectGradeRepositoryInterface
{
    /** @var array<string, SubjectGrade> */
    private $grades = [];

    public function findById(string $id): ?SubjectGrade
    {
        return isset($this->grades[$id]) ? clone $this->grades[$id] : null;
    }

    /**
     * @return SubjectGrade[]
     */
    public function findAllBySubject(string $subjectId): array
    {
        $result = [];

        foreach ($this->grades as $grade) {
            if ($grade->belongsToSubject($subjectId)) {
                $result[] = clone $grade;
            }
        }

        return $result;
    }

    public function save(SubjectGrade $grade): void
    {
        $this->grades[$grade->id()] = clone $grade;
    }

    public function delete(string $id): void
    {
        unset($this->grades[$id]);
    }
}
