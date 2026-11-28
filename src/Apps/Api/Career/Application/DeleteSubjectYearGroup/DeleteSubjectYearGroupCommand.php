<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Application\DeleteSubjectYearGroup;

final class DeleteSubjectYearGroupCommand
{
    /** @var string */
    public $careerId;

    /** @var string */
    public $groupId;

    public function __construct(string $careerId, string $groupId)
    {
        $this->careerId = $careerId;
        $this->groupId = $groupId;
    }
}
