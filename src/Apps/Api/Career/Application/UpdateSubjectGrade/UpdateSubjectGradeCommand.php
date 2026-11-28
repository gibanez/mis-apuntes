<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Application\UpdateSubjectGrade;

final class UpdateSubjectGradeCommand
{
    /** @var string */
    public $subjectId;

    /** @var string */
    public $gradeId;

    /** @var string */
    public $grade;

    /** @var string */
    public $gradedAt;

    /** @var string|null */
    public $description;

    /** @var string[] */
    public $fileIds;

    /**
     * @param string[] $fileIds
     */
    public function __construct(
        string $subjectId,
        string $gradeId,
        string $grade,
        string $gradedAt,
        ?string $description,
        array $fileIds = []
    ) {
        $this->subjectId = $subjectId;
        $this->gradeId = $gradeId;
        $this->grade = $grade;
        $this->gradedAt = $gradedAt;
        $this->description = $description;
        $this->fileIds = $fileIds;
    }
}
