<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Application\DeleteSubjectSection;

final class DeleteSubjectSectionCommand
{
    /** @var string */
    public $subjectId;

    /** @var string */
    public $sectionId;

    public function __construct(string $subjectId, string $sectionId)
    {
        $this->subjectId = $subjectId;
        $this->sectionId = $sectionId;
    }
}
