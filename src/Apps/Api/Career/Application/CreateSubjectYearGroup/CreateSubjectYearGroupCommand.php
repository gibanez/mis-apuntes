<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Application\CreateSubjectYearGroup;

final class CreateSubjectYearGroupCommand
{
    /** @var string */
    public $careerId;

    /** @var string */
    public $name;

    public function __construct(string $careerId, string $name)
    {
        $this->careerId = $careerId;
        $this->name = $name;
    }
}
