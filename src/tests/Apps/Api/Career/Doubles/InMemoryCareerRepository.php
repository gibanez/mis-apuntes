<?php

declare(strict_types=1);

namespace Gaby\Tests\Apps\Api\Career\Doubles;

use Gaby\Apps\Api\Career\Domain\Career;
use Gaby\Apps\Api\Career\Domain\CareerRepositoryInterface;

final class InMemoryCareerRepository implements CareerRepositoryInterface
{
    /** @var array<string, Career> */
    private $careers = [];

    public function findById(string $id): ?Career
    {
        return isset($this->careers[$id]) ? clone $this->careers[$id] : null;
    }

    /**
     * @return Career[]
     */
    public function findAll(): array
    {
        return array_map(function (Career $career): Career {
            return clone $career;
        }, array_values($this->careers));
    }

    public function save(Career $career): void
    {
        $this->careers[$career->id()] = clone $career;
    }

    public function delete(string $id): void
    {
        unset($this->careers[$id]);
    }
}
