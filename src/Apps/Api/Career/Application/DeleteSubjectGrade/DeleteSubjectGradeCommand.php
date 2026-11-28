<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Application\DeleteSubjectGrade;

final class DeleteSubjectGradeCommand
{
    /** @var string */
    public $subjectId;

    /** @var string */
    public $gradeId;

    public function __construct(string $subjectId, string $gradeId)
    {
        $this->subjectId = $subjectId;
        $this->gradeId = $gradeId;
    }
}
