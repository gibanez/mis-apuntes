<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Application\ListSubjectYearGroups;

final class ListSubjectYearGroupsQuery
{
    /** @var string */
    public $careerId;

    public function __construct(string $careerId)
    {
        $this->careerId = $careerId;
    }
}
