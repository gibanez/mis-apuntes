<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Application\ListSubjectFiles;

final class ListSubjectFilesQuery
{
    /** @var string|null */
    public $subjectId;

    /** @var string|null */
    public $userId;

    public function __construct(?string $subjectId = null, ?string $userId = null)
    {
        $this->subjectId = $subjectId;
        $this->userId = $userId;
    }
}
