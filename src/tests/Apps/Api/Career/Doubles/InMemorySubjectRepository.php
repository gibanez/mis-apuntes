<?php

declare(strict_types=1);

namespace Gaby\Tests\Apps\Api\Career\Doubles;

use Gaby\Apps\Api\Career\Domain\Subject;
use Gaby\Apps\Api\Career\Domain\SubjectRepositoryInterface;

final class InMemorySubjectRepository implements SubjectRepositoryInterface
{
    /** @var array<string, Subject> */
    private $subjects = [];

    public function findById(string $id): ?Subject
    {
        return isset($this->subjects[$id]) ? clone $this->subjects[$id] : null;
    }

    public function findByIdOrSlug(string $idOrSlug): ?Subject
    {
        $found = $this->findById($idOrSlug);
        if ($found !== null) {
            return $found;
        }

        foreach ($this->subjects as $subject) {
            if ($subject->slug() === $idOrSlug) {
                return clone $subject;
            }
        }

        return null;
    }

    public function existsBySlug(string $slug, ?string $excludeId = null): bool
    {
        foreach ($this->subjects as $subject) {
            if ($subject->slug() === $slug && $subject->id() !== $excludeId) {
                return true;
            }
        }

        return false;
    }

    public function existsBySlugForCareer(string $slug, string $careerId, ?string $excludeId = null): bool
    {
        foreach ($this->subjects as $subject) {
            if ($subject->slug() === $slug
                && $subject->careerId() === $careerId
                && $subject->id() !== $excludeId
            ) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return Subject[]
     */
    public function findAllByCareer(string $careerId): array
    {
        $result = [];

        foreach ($this->subjects as $subject) {
            if ($subject->careerId() === $careerId) {
                $result[] = clone $subject;
            }
        }

        return $result;
    }

    public function save(Subject $subject): void
    {
        $this->subjects[$subject->id()] = clone $subject;
    }

    public function delete(string $id): void
    {
        unset($this->subjects[$id]);
    }
}
