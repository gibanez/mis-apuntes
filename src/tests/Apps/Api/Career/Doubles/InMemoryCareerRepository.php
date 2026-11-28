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

    public function findByIdOrSlug(string $idOrSlug): ?Career
    {
        $found = $this->findById($idOrSlug);
        if ($found !== null) {
            return $found;
        }

        foreach ($this->careers as $career) {
            if ($career->slug() === $idOrSlug) {
                return clone $career;
            }
        }

        return null;
    }

    public function findByIdForUser(string $id, string $userId): ?Career
    {
        $career = $this->findById($id);

        return $career !== null && $career->belongsToUser($userId) ? $career : null;
    }

    public function findByIdOrSlugForUser(string $idOrSlug, string $userId): ?Career
    {
        $career = $this->findByIdOrSlug($idOrSlug);

        return $career !== null && $career->belongsToUser($userId) ? $career : null;
    }

    public function existsBySlug(string $slug, ?string $excludeId = null): bool
    {
        foreach ($this->careers as $career) {
            if ($career->slug() === $slug && $career->id() !== $excludeId) {
                return true;
            }
        }

        return false;
    }

    public function existsBySlugForUser(string $slug, string $userId, ?string $excludeId = null): bool
    {
        foreach ($this->careers as $career) {
            if ($career->slug() === $slug
                && $career->belongsToUser($userId)
                && $career->id() !== $excludeId
            ) {
                return true;
            }
        }

        return false;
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

    /**
     * @return Career[]
     */
    public function findAllForUser(string $userId): array
    {
        return array_values(array_filter(
            $this->findAll(),
            function (Career $career) use ($userId): bool {
                return $career->belongsToUser($userId);
            }
        ));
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
