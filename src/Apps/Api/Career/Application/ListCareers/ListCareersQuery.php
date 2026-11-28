<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Application\ListCareers;

final class ListCareersQuery
{
    /** @var string|null */
    public $userId;

    public function __construct(?string $userId = null)
    {
        $this->userId = $userId;
    }
}
