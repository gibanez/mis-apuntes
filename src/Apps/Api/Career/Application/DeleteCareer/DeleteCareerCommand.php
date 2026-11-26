<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Application\DeleteCareer;

final class DeleteCareerCommand
{
    /** @var string */
    public $id;

    public function __construct(string $id)
    {
        $this->id = $id;
    }
}
