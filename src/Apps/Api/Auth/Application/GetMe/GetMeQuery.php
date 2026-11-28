<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Auth\Application\GetMe;

final class GetMeQuery
{
    /** @var string */
    public $userId;

    public function __construct(string $userId)
    {
        $this->userId = $userId;
    }
}
