<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Application\DeleteSubjectGrade;

use Gaby\Apps\Api\Career\Domain\Exception\SubjectGradeNotFoundException;
use Gaby\Apps\Api\Career\Domain\SubjectGradeRepositoryInterface;

final class DeleteSubjectGradeHandler
{
    /** @var SubjectGradeRepositoryInterface */
    private $grades;

    public function __construct(SubjectGradeRepositoryInterface $grades)
    {
        $this->grades = $grades;
    }

    public function handle(DeleteSubjectGradeCommand $command): void
    {
        $grade = $this->grades->findById($command->gradeId);

        if ($grade === null || !$grade->belongsToSubject($command->subjectId)) {
            throw SubjectGradeNotFoundException::withIdForSubject(
                $command->gradeId,
                $command->subjectId
            );
        }

        $this->grades->delete($command->gradeId);
    }
}
