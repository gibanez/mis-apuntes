<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Application\GetCareer;

final class GetCareerQuery
{
    /** @var string */
    public $id;

    public function __construct(string $id)
    {
        $this->id = $id;
    }
}
