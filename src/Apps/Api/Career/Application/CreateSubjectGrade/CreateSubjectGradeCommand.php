<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Application\CreateSubjectGrade;

final class CreateSubjectGradeCommand
{
    /** @var string */
    public $subjectId;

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
        string $grade,
        string $gradedAt,
        ?string $description,
        array $fileIds = []
    ) {
        $this->subjectId = $subjectId;
        $this->grade = $grade;
        $this->gradedAt = $gradedAt;
        $this->description = $description;
        $this->fileIds = $fileIds;
    }
}
