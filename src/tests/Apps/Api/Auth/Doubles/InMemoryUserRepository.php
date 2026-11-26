<?php

declare(strict_types=1);

namespace Gaby\Tests\Apps\Api\Auth\Doubles;

use Gaby\Apps\Api\User\Domain\User;
use Gaby\Apps\Api\User\Domain\UserRepositoryInterface;

final class InMemoryUserRepository implements UserRepositoryInterface
{
    /** @var array<string, User> */
    private $users = [];

    public function findById(string $id): ?User
    {
        return isset($this->users[$id]) ? clone $this->users[$id] : null;
    }

    public function findByEmail(string $email): ?User
    {
        foreach ($this->users as $user) {
            if ($user->email() === $email) {
                return clone $user;
            }
        }

        return null;
    }

    public function findByGoogleId(string $googleId): ?User
    {
        foreach ($this->users as $user) {
            if ($user->googleId() === $googleId) {
                return clone $user;
            }
        }

        return null;
    }

    public function existsByEmail(string $email): bool
    {
        return $this->findByEmail($email) !== null;
    }

    public function save(User $user): void
    {
        $this->users[$user->id()] = clone $user;
    }
}
