<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Application\ListSubjectFiles;

final class ListSubjectFilesQuery
{
    /** @var string|null */
    public $subjectId;

    public function __construct(?string $subjectId = null)
    {
        $this->subjectId = $subjectId;
    }
}
