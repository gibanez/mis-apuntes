<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\User\Domain;

interface UserRepositoryInterface
{
    public function findById(string $id): ?User;

    public function findByEmail(string $email): ?User;

    /**
     * Used by the future Google login flow; no local password is required.
     */
    public function findByGoogleId(string $googleId): ?User;

    public function existsByEmail(string $email): bool;

    public function save(User $user): void;
}
