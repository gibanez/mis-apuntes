<?php

declare(strict_types=1);

namespace Gaby\Tests\Apps\Api\Career\Doubles;

use Gaby\Apps\Api\Career\Domain\SubjectFile;
use Gaby\Apps\Api\Career\Domain\SubjectFileRepositoryInterface;

final class InMemorySubjectFileRepository implements SubjectFileRepositoryInterface
{
    /** @var array<string, SubjectFile> */
    private $files = [];

    public function findById(string $id): ?SubjectFile
    {
        return isset($this->files[$id]) ? clone $this->files[$id] : null;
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

    public function save(SubjectFile $file): void
    {
        $this->files[$file->id()] = clone $file;
    }

    public function delete(string $id): void
    {
        unset($this->files[$id]);
    }
}
