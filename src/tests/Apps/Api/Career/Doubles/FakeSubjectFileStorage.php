<?php

declare(strict_types=1);

namespace Gaby\Tests\Apps\Api\Career\Doubles;

use Gaby\Apps\Api\Career\Domain\StoredSubjectFile;
use Gaby\Apps\Api\Career\Domain\SubjectFile;
use Gaby\Apps\Api\Career\Domain\SubjectFileStorageInterface;

final class FakeSubjectFileStorage implements SubjectFileStorageInterface
{
    /** @var string[] */
    private $stored = [];

    /** @var string[] */
    private $deleted = [];

    public function store(
        string $subjectId,
        string $temporaryPath,
        string $originalName,
        string $mimeType,
        int $sizeBytes
    ): StoredSubjectFile {
        $mimeType = SubjectFile::normalizeMime($mimeType, $originalName);
        $extension = SubjectFile::extensionForMime($mimeType);
        $path = 'media/subjects/' . $subjectId . '/fake.' . $extension;
        $this->stored[] = $path;

        return new StoredSubjectFile($path, $mimeType, $extension, $sizeBytes);
    }

    public function delete(string $path): void
    {
        $this->deleted[] = $path;
    }

    public function absolutePath(string $path): string
    {
        return '/fake/public/' . $path;
    }

    /**
     * @return string[]
     */
    public function storedPaths(): array
    {
        return $this->stored;
    }

    /**
     * @return string[]
     */
    public function deletedPaths(): array
    {
        return $this->deleted;
    }
}
