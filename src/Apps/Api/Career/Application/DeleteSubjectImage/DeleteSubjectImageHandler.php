<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Application\DeleteSubjectImage;

use Gaby\Apps\Api\Career\Domain\Exception\SubjectNotFoundException;
use Gaby\Apps\Api\Career\Domain\Subject;
use Gaby\Apps\Api\Career\Domain\SubjectFileStorageInterface;
use Gaby\Apps\Api\Career\Domain\SubjectRepositoryInterface;
use Gaby\Shared\Domain\TransactionManagerInterface;
use Throwable;

final class DeleteSubjectImageHandler
{
    /** @var SubjectRepositoryInterface */
    private $subjects;

    /** @var SubjectFileStorageInterface */
    private $storage;

    /** @var TransactionManagerInterface */
    private $transactions;

    public function __construct(
        SubjectRepositoryInterface $subjects,
        SubjectFileStorageInterface $storage,
        TransactionManagerInterface $transactions
    ) {
        $this->subjects = $subjects;
        $this->storage = $storage;
        $this->transactions = $transactions;
    }

    public function handle(DeleteSubjectImageCommand $command): Subject
    {
        $subject = $this->subjects->findById($command->subjectId);

        if ($subject === null) {
            throw SubjectNotFoundException::withId($command->subjectId);
        }

        $path = $subject->imagePath();

        if ($path === null) {
            return $subject;
        }

        $subject->replaceImage(null);

        try {
            $this->transactions->transactional(function () use ($subject): void {
                $this->subjects->save($subject);
            });
        } catch (Throwable $error) {
            $subject->replaceImage($path);
            throw $error;
        }

        $this->storage->delete($path);

        return $subject;
    }
}
