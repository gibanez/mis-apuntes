<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Domain;

interface CareerRepositoryInterface
{
    public function findById(string $id): ?Career;

    /**
     * @return Career[]
     */
    public function findAll(): array;

    public function save(Career $career): void;

    public function delete(string $id): void;
}
