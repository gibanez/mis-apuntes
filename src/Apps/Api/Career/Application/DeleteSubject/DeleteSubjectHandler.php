<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Application\DeleteSubject;

use Gaby\Apps\Api\Career\Domain\CareerRepositoryInterface;
use Gaby\Apps\Api\Career\Domain\Exception\CareerNotFoundException;
use Gaby\Apps\Api\Career\Domain\Exception\SubjectNotFoundException;
use Gaby\Apps\Api\Career\Domain\SubjectFileRepositoryInterface;
use Gaby\Apps\Api\Career\Domain\SubjectFileStorageInterface;
use Gaby\Apps\Api\Career\Domain\SubjectRepositoryInterface;
use Gaby\Shared\Domain\TransactionManagerInterface;

final class DeleteSubjectHandler
{
    /** @var CareerRepositoryInterface */
    private $careers;

    /** @var SubjectRepositoryInterface */
    private $subjects;

    /** @var SubjectFileRepositoryInterface */
    private $files;

    /** @var SubjectFileStorageInterface */
    private $storage;

    /** @var TransactionManagerInterface */
    private $transactions;

    public function __construct(
        CareerRepositoryInterface $careers,
        SubjectRepositoryInterface $subjects,
        SubjectFileRepositoryInterface $files,
        SubjectFileStorageInterface $storage,
        TransactionManagerInterface $transactions
    ) {
        $this->careers = $careers;
        $this->subjects = $subjects;
        $this->files = $files;
        $this->storage = $storage;
        $this->transactions = $transactions;
    }

    public function handle(DeleteSubjectCommand $command): void
    {
        if ($this->careers->findById($command->careerId) === null) {
            throw CareerNotFoundException::withId($command->careerId);
        }

        $subject = $this->subjects->findById($command->subjectId);

        if ($subject === null || !$subject->belongsToCareer($command->careerId)) {
            throw SubjectNotFoundException::withIdForCareer($command->subjectId, $command->careerId);
        }

        // The FK cascade removes the rows; keep the paths to clean the disk
        // only after the delete is committed (files cannot be rolled back).
        $paths = [];

        foreach ($this->files->findAllBySubject($command->subjectId) as $file) {
            $paths[] = $file->path();
        }

        $imagePath = $subject->imagePath();

        $this->transactions->transactional(function () use ($command): void {
            $this->subjects->delete($command->subjectId);
        });

        foreach ($paths as $path) {
            $this->storage->delete($path);
        }

        if ($imagePath !== null && $imagePath !== '') {
            $this->storage->delete($imagePath);
        }
    }
}
