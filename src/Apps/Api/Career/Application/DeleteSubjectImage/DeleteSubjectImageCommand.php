<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Application\DeleteSubjectImage;

final class DeleteSubjectImageCommand
{
    /** @var string */
    public $subjectId;

    public function __construct(string $subjectId)
    {
        $this->subjectId = $subjectId;
    }
}
