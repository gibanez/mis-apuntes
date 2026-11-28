<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Auth\Application\UpdateMe;

final class UpdateMeCommand
{
    /** @var string */
    public $userId;

    /** @var string|null */
    public $defaultYearGroupId;

    public function __construct(string $userId, ?string $defaultYearGroupId)
    {
        $this->userId = $userId;
        $this->defaultYearGroupId = $defaultYearGroupId;
    }
}
