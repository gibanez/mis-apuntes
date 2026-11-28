<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Application\UpdateSubjectYearGroup;

final class UpdateSubjectYearGroupCommand
{
    /** @var string */
    public $careerId;

    /** @var string */
    public $groupId;

    /** @var string */
    public $name;

    /** @var string|null */
    public $moveSubjectsTo;

    public function __construct(string $careerId, string $groupId, string $name, ?string $moveSubjectsTo = null)
    {
        $this->careerId = $careerId;
        $this->groupId = $groupId;
        $this->name = $name;
        $this->moveSubjectsTo = $moveSubjectsTo;
    }
}
