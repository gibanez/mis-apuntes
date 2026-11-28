<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Application\CreateCareer;

final class CreateCareerCommand
{
    /** @var string */
    public $name;

    /** @var string|null */
    public $description;

    /** @var int|null */
    public $durationSemesters;

    /** @var string */
    public $status;

    /** @var string */
    public $userId;

    public function __construct(
        string $name,
        ?string $description,
        ?int $durationSemesters,
        string $status,
        string $userId = 'user-1'
    ) {
        $this->name = $name;
        $this->description = $description;
        $this->durationSemesters = $durationSemesters;
        $this->status = $status;
        $this->userId = $userId;
    }
}
