<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Application\ListSubjectGrades;

use Gaby\Apps\Api\Career\Domain\Exception\SubjectNotFoundException;
use Gaby\Apps\Api\Career\Domain\SubjectGrade;
use Gaby\Apps\Api\Career\Domain\SubjectGradeRepositoryInterface;
use Gaby\Apps\Api\Career\Domain\SubjectRepositoryInterface;

final class ListSubjectGradesHandler
{
    /** @var SubjectRepositoryInterface */
    private $subjects;

    /** @var SubjectGradeRepositoryInterface */
    private $grades;

    public function __construct(
        SubjectRepositoryInterface $subjects,
        SubjectGradeRepositoryInterface $grades
    ) {
        $this->subjects = $subjects;
        $this->grades = $grades;
    }

    /**
     * @return SubjectGrade[]
     */
    public function handle(ListSubjectGradesQuery $query): array
    {
        if ($this->subjects->findById($query->subjectId) === null) {
            throw SubjectNotFoundException::withId($query->subjectId);
        }

        return $this->grades->findAllBySubject($query->subjectId);
    }
}
