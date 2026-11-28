<?php

declare(strict_types=1);

namespace Gaby\Tests\Apps\Api\Career\Doubles;

use Gaby\Apps\Api\Career\Domain\SubjectFile;
use Gaby\Apps\Api\Career\Domain\SubjectFileRepositoryInterface;

final class InMemorySubjectFileRepository implements SubjectFileRepositoryInterface
{
    /** @var array<string, SubjectFile> */
    private $files = [];

    /** @var callable|null */
    private $ownerForSubject;

    public function __construct(?callable $ownerForSubject = null)
    {
        $this->ownerForSubject = $ownerForSubject;
    }

    public function findById(string $id): ?SubjectFile
    {
        return isset($this->files[$id]) ? clone $this->files[$id] : null;
    }

    public function findByIdForUser(string $id, string $userId): ?SubjectFile
    {
        $file = $this->findById($id);

        return $file !== null && $this->belongsToUser($file, $userId) ? $file : null;
    }

    /**
     * @return SubjectFile[]
     */
    public function findAllBySubject(string $subjectId): array
    {
        $result = [];

        foreach ($this->files as $file) {
            if ($file->belongsToSubject($subjectId)) {
                $result[] = clone $file;
            }
        }

        return $result;
    }

    /**
     * @return SubjectFile[]
     */
    public function findAll(): array
    {
        return array_map(function (SubjectFile $file): SubjectFile {
            return clone $file;
        }, array_values($this->files));
    }

    /**
     * @return SubjectFile[]
     */
    public function findAllForUser(string $userId): array
    {
        return array_values(array_filter(
            $this->findAll(),
            function (SubjectFile $file) use ($userId): bool {
                return $this->belongsToUser($file, $userId);
            }
        ));
    }

    public function save(SubjectFile $file): void
    {
        $this->files[$file->id()] = clone $file;
    }

    public function delete(string $id): void
    {
        unset($this->files[$id]);
    }

    private function belongsToUser(SubjectFile $file, string $userId): bool
    {
        if ($this->ownerForSubject === null) {
            return true;
        }

        return call_user_func($this->ownerForSubject, $file->subjectId()) === $userId;
    }
}
