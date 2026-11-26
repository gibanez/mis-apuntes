<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Application;

use Gaby\Apps\Api\Career\Domain\Exception\SubjectFileNotFoundException;
use Gaby\Apps\Api\Career\Domain\Exception\SubjectNotFoundException;
use Gaby\Apps\Api\Career\Domain\SubjectFileRepositoryInterface;
use Gaby\Apps\Api\Career\Domain\SubjectRepositoryInterface;
use InvalidArgumentException;

/**
 * Shared validation for section commands: file ids must exist and belong to
 * the subject of the URL. Notes are normalized by the domain entity.
 */
final class SubjectSectionInput
{
    /** @var SubjectRepositoryInterface */
    private $subjects;

    /** @var SubjectFileRepositoryInterface */
    private $files;

    public function __construct(
        SubjectRepositoryInterface $subjects,
        SubjectFileRepositoryInterface $files
    ) {
        $this->subjects = $subjects;
        $this->files = $files;
    }

    /**
     * @param string[] $fileIds
     * @param array<int, array<string, mixed>> $noteRows
     * @return array{0: string[], 1: array<int, array<string, mixed>>}
     */
    public function normalize(string $subjectId, array $fileIds, array $noteRows): array
    {
        if ($this->subjects->findById($subjectId) === null) {
            throw SubjectNotFoundException::withId($subjectId);
        }

        $validFileIds = [];

        foreach ($fileIds as $fileId) {
            if (!is_string($fileId) || trim($fileId) === '') {
                throw new InvalidArgumentException('File ids must be non-empty strings.');
            }

            $fileId = trim($fileId);
            $file = $this->files->findById($fileId);

            if ($file === null || !$file->belongsToSubject($subjectId)) {
                throw SubjectFileNotFoundException::withId($fileId);
            }

            $validFileIds[] = $fileId;
        }

        $validNotes = [];

        foreach ($noteRows as $row) {
            if (!is_array($row)) {
                throw new InvalidArgumentException('Each note must be an object.');
            }

            $validNotes[] = [
                'id' => isset($row['id']) ? (string) $row['id'] : null,
                'title' => $row['title'] ?? null,
                'content' => $row['content'] ?? '',
                'source' => $row['source'] ?? null,
            ];
        }

        return [array_values(array_unique($validFileIds)), $validNotes];
    }
}
