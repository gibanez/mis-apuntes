<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Application\ListSubjects;

final class ListSubjectsQuery
{
    /** @var string */
    public $careerId;

    public function __construct(string $careerId)
    {
        $this->careerId = $careerId;
    }
}
