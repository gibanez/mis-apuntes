<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Application\UpdateSubjectSection;

final class UpdateSubjectSectionCommand
{
    /** @var string */
    public $subjectId;

    /** @var string */
    public $sectionId;

    /** @var string */
    public $title;

    /** @var string[] */
    public $fileIds;

    /** @var array<int, array<string, mixed>> */
    public $noteRows;

    /**
     * @param string[] $fileIds
     * @param array<int, array<string, mixed>> $noteRows
     */
    public function __construct(
        string $subjectId,
        string $sectionId,
        string $title,
        array $fileIds = [],
        array $noteRows = []
    ) {
        $this->subjectId = $subjectId;
        $this->sectionId = $sectionId;
        $this->title = $title;
        $this->fileIds = $fileIds;
        $this->noteRows = $noteRows;
    }
}
