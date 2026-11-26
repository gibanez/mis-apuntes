<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Application\DeleteSubjectFile;

final class DeleteSubjectFileCommand
{
    /** @var string */
    public $subjectId;

    /** @var string */
    public $fileId;

    public function __construct(string $subjectId, string $fileId)
    {
        $this->subjectId = $subjectId;
        $this->fileId = $fileId;
    }
}
