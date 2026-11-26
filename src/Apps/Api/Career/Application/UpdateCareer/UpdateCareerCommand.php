<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Application\UpdateCareer;

final class UpdateCareerCommand
{
    /** @var string */
    public $id;

    /** @var string */
    public $name;

    /** @var string|null */
    public $description;

    /** @var int|null */
    public $durationSemesters;

    /** @var string */
    public $status;

    public function __construct(
        string $id,
        string $name,
        ?string $description,
        ?int $durationSemesters,
        string $status
    ) {
        $this->id = $id;
        $this->name = $name;
        $this->description = $description;
        $this->durationSemesters = $durationSemesters;
        $this->status = $status;
    }
}
