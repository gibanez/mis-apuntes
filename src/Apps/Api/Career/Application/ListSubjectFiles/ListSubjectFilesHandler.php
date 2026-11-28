<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Application\ListSubjectFiles;

use Gaby\Apps\Api\Career\Domain\Exception\SubjectNotFoundException;
use Gaby\Apps\Api\Career\Domain\SubjectFile;
use Gaby\Apps\Api\Career\Domain\SubjectFileRepositoryInterface;
use Gaby\Apps\Api\Career\Domain\SubjectRepositoryInterface;

final class ListSubjectFilesHandler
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
     * @return SubjectFile[]
     */
    public function handle(ListSubjectFilesQuery $query): array
    {
        if ($query->subjectId === null) {
            return $query->userId === null
                ? $this->files->findAll()
                : $this->files->findAllForUser($query->userId);
        }

        if ($this->subjects->findById($query->subjectId) === null) {
            throw SubjectNotFoundException::withId($query->subjectId);
        }

        return $this->files->findAllBySubject($query->subjectId);
    }
}
