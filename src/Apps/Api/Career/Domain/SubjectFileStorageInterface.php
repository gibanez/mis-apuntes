<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Domain;

interface SubjectFileStorageInterface
{
    public function store(
        string $subjectId,
        string $temporaryPath,
        string $originalName,
        string $mimeType,
        int $sizeBytes
    ): StoredSubjectFile;

    public function delete(string $path): void;

    /**
     * Resolves the stored relative path to an absolute path on disk.
     */
    public function absolutePath(string $path): string;
}
