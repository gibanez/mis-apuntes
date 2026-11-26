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
