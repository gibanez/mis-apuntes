<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Application;

use Gaby\Apps\Api\Career\Domain\Exception\SubjectFileNotFoundException;
use Gaby\Apps\Api\Career\Domain\Exception\SubjectNotFoundException;
use Gaby\Apps\Api\Career\Domain\SubjectFileRepositoryInterface;
use Gaby\Apps\Api\Career\Domain\SubjectRepositoryInterface;
use InvalidArgumentException;

/**
 * Shared validation for grade commands: the subject must exist and every
 * attached file must be an image belonging to that subject.
 */
final class SubjectGradeInput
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
     * @return string[]
     */
    public function normalize(string $subjectId, array $fileIds): array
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

            if (!$file->isImage()) {
                throw new InvalidArgumentException('Grade attachments must be images.');
            }

            $validFileIds[] = $fileId;
        }

        return array_values(array_unique($validFileIds));
    }
}
