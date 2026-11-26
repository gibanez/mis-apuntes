<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Domain;

interface SubjectRepositoryInterface
{
    public function findById(string $id): ?Subject;

    /**
     * @return Subject[]
     */
    public function findAllByCareer(string $careerId): array;

    public function save(Subject $subject): void;

    public function delete(string $id): void;
}
