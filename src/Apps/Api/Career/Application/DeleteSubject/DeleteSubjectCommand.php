<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Application\DeleteSubject;

final class DeleteSubjectCommand
{
    /** @var string */
    public $careerId;

    /** @var string */
    public $subjectId;

    public function __construct(string $careerId, string $subjectId)
    {
        $this->careerId = $careerId;
        $this->subjectId = $subjectId;
    }
}
