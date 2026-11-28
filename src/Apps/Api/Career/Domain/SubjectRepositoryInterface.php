<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Domain;

interface SubjectRepositoryInterface
{
    public function findById(string $id): ?Subject;

    public function findByIdOrSlug(string $idOrSlug): ?Subject;

    public function existsBySlug(string $slug, ?string $excludeId = null): bool;

    public function existsBySlugForCareer(string $slug, string $careerId, ?string $excludeId = null): bool;

    /**
     * @return Subject[]
     */
    public function findAllByCareer(string $careerId): array;

    public function save(Subject $subject): void;

    public function delete(string $id): void;
}
