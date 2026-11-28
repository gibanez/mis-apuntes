<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Application\GenerateStudyCardsFromNotes;

final class GenerateStudyCardsFromNotesCommand
{
    /** @var string */
    public $subjectId;

    /** @var bool */
    public $force;

    public function __construct(string $subjectId, bool $force = false)
    {
        $this->subjectId = $subjectId;
        $this->force = $force;
    }
}
