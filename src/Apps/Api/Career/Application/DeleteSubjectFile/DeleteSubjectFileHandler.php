<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Application\DeleteSubjectFile;

use Gaby\Apps\Api\Career\Domain\Exception\SubjectFileNotFoundException;
use Gaby\Apps\Api\Career\Domain\SubjectFileRepositoryInterface;
use Gaby\Apps\Api\Career\Domain\SubjectFileStorageInterface;

final class DeleteSubjectFileHandler
{
    /** @var SubjectFileRepositoryInterface */
    private $files;

    /** @var SubjectFileStorageInterface */
    private $storage;

    public function __construct(
        SubjectFileRepositoryInterface $files,
        SubjectFileStorageInterface $storage
    ) {
        $this->files = $files;
        $this->storage = $storage;
    }

    public function handle(DeleteSubjectFileCommand $command): void
    {
        $file = $this->files->findById($command->fileId);

        if ($file === null || !$file->belongsToSubject($command->subjectId)) {
            throw SubjectFileNotFoundException::withId($command->fileId);
        }

        $this->files->delete($file->id());
        $this->storage->delete($file->path());

        if ($file->pdfPath() !== null) {
            $this->storage->delete($file->pdfPath());
        }
    }
}
