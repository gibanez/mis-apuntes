<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Domain;

interface CareerRepositoryInterface
{
    public function findById(string $id): ?Career;

    public function findByIdOrSlug(string $idOrSlug): ?Career;

    public function findByIdForUser(string $id, string $userId): ?Career;

    public function findByIdOrSlugForUser(string $idOrSlug, string $userId): ?Career;

    public function existsBySlug(string $slug, ?string $excludeId = null): bool;

    public function existsBySlugForUser(string $slug, string $userId, ?string $excludeId = null): bool;

    /**
     * @return Career[]
     */
    public function findAll(): array;

    /**
     * @return Career[]
     */
    public function findAllForUser(string $userId): array;

    public function save(Career $career): void;

    public function delete(string $id): void;
}
