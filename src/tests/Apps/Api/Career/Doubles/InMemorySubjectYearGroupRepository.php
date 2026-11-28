<?php

declare(strict_types=1);

namespace Gaby\Tests\Apps\Api\Career\Doubles;

use Gaby\Apps\Api\Career\Domain\SubjectYearGroup;
use Gaby\Apps\Api\Career\Domain\SubjectYearGroupRepositoryInterface;

final class InMemorySubjectYearGroupRepository implements SubjectYearGroupRepositoryInterface
{
    /** @var array<string, SubjectYearGroup> */
    private $groups = [];

    /** @var array<string, string|null> */
    private $subjectGroups = [];

    public function findById(string $id): ?SubjectYearGroup
    {
        return isset($this->groups[$id]) ? clone $this->groups[$id] : null;
    }

    public function findByIdOrSlug(string $idOrSlug): ?SubjectYearGroup
    {
        $found = $this->findById($idOrSlug);
        if ($found !== null) {
            return $found;
        }

        foreach ($this->groups as $group) {
            if ($group->slug() === $idOrSlug) {
                return clone $group;
            }
        }

        return null;
    }

    public function existsBySlug(string $careerId, string $slug, ?string $excludeId = null): bool
    {
        foreach ($this->groups as $group) {
            if (
                $group->careerId() === $careerId
                && $group->slug() === $slug
                && $group->id() !== $excludeId
            ) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return SubjectYearGroup[]
     */
    public function findAllByCareer(string $careerId): array
    {
        $result = [];

        foreach ($this->groups as $group) {
            if ($group->careerId() === $careerId) {
                $result[] = clone $group;
            }
        }

        return $result;
    }

    public function save(SubjectYearGroup $group): void
    {
        $this->groups[$group->id()] = clone $group;
    }

    public function delete(string $id): void
    {
        unset($this->groups[$id]);
        $this->clearSubjectGroup($id);
    }

    /**
     * @return string[]
     */
    public function findSubjectIdsByGroup(string $groupId): array
    {
        return array_keys(array_filter($this->subjectGroups, function (?string $current) use ($groupId): bool {
            return $current === $groupId;
        }));
    }

    public function clearSubjectGroup(string $groupId): void
    {
        foreach ($this->subjectGroups as $subjectId => $current) {
            if ($current === $groupId) {
                $this->subjectGroups[$subjectId] = null;
            }
        }
    }

    public function moveSubjects(string $fromGroupId, string $toGroupId): void
    {
        foreach ($this->subjectGroups as $subjectId => $current) {
            if ($current === $fromGroupId) {
                $this->subjectGroups[$subjectId] = $toGroupId;
            }
        }
    }

    public function assignSubject(string $subjectId, ?string $groupId): void
    {
        $this->subjectGroups[$subjectId] = $groupId;
    }

    public function subjectGroup(string $subjectId): ?string
    {
        return $this->subjectGroups[$subjectId] ?? null;
    }
}
