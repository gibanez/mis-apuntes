<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Infrastructure\Storage;

use Gaby\Apps\Api\Career\Domain\StoredSubjectFile;
use Gaby\Apps\Api\Career\Domain\SubjectFile;
use Gaby\Apps\Api\Career\Domain\SubjectFileStorageInterface;
use Gaby\Shared\Config\Env;
use InvalidArgumentException;
use RuntimeException;

final class LocalSubjectFileStorage implements SubjectFileStorageInterface
{
    public function store(
        string $subjectId,
        string $temporaryPath,
        string $originalName,
        string $mimeType,
        int $sizeBytes
    ): StoredSubjectFile {
        if (preg_match('/^[a-f0-9-]{36}$/i', $subjectId) !== 1) {
            throw new InvalidArgumentException('Invalid subject id.');
        }

        $detectedMime = function_exists('mime_content_type')
            ? (string) mime_content_type($temporaryPath)
            : $mimeType;
        // The server-side detection wins, but M4A arrives as `video/mp4`:
        // normalize by extension before choosing the whitelist entry.
        $mime = SubjectFile::normalizeMime($detectedMime !== '' ? $detectedMime : $mimeType, $originalName);
        $extension = SubjectFile::extensionForMime($mime);

        if ($extension === '') {
            throw new InvalidArgumentException('Unsupported file type.');
        }

        $relativePath = 'media/subjects/' . $subjectId . '/' . bin2hex(random_bytes(16)) . '.' . $extension;
        $absolutePath = Env::rootPath() . '/storage/' . $relativePath;
        $directory = dirname($absolutePath);

        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
            throw new RuntimeException('Could not create the upload directory.');
        }

        $moved = move_uploaded_file($temporaryPath, $absolutePath);

        if (!$moved && !rename($temporaryPath, $absolutePath)) {
            throw new RuntimeException('Could not store the uploaded file.');
        }

        return new StoredSubjectFile($relativePath, $mime, $extension, $sizeBytes);
    }

    public function delete(string $path): void
    {
        if (strpos($path, 'media/subjects/') !== 0) {
            return;
        }

        $absolutePath = $this->absolutePath($path);

        if (is_file($absolutePath)) {
            unlink($absolutePath);
        }
    }

    public function absolutePath(string $path): string
    {
        if (strpos($path, 'media/subjects/') !== 0) {
            throw new InvalidArgumentException('Invalid file path.');
        }

        return Env::rootPath() . '/storage/' . $path;
    }
}
