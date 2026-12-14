<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Application\UploadSubjectImage;

use Gaby\Apps\Api\Career\Domain\Exception\SubjectNotFoundException;
use Gaby\Apps\Api\Career\Domain\Subject;
use Gaby\Apps\Api\Career\Domain\SubjectFile;
use Gaby\Apps\Api\Career\Domain\SubjectFileStorageInterface;
use Gaby\Apps\Api\Career\Domain\SubjectRepositoryInterface;
use Gaby\Shared\Domain\TransactionManagerInterface;
use InvalidArgumentException;
use Throwable;

final class UploadSubjectImageHandler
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

    public function handle(UploadSubjectImageCommand $command): Subject
    {
        $subject = $this->subjects->findById($command->subjectId);

        if ($subject === null) {
            throw SubjectNotFoundException::withId($command->subjectId);
        }

        if ($command->sizeBytes <= 0 || $command->sizeBytes > SubjectFile::MAX_SIZE_BYTES) {
            throw new InvalidArgumentException(sprintf(
                'File size must be between 1 byte and %d MB.',
                (int) (SubjectFile::MAX_SIZE_BYTES / (1024 * 1024))
            ));
        }

        if ($command->temporaryPath === '' || !is_file($command->temporaryPath)) {
            throw new InvalidArgumentException('Uploaded file was not found.');
        }

        $stored = $this->storage->store(
            $command->subjectId,
            $command->temporaryPath,
            $command->originalName,
            $command->mimeType,
            $command->sizeBytes
        );

        if (!SubjectFile::isImageMime($stored->mimeType())) {
            $this->storage->delete($stored->path());
            throw new InvalidArgumentException('Subject image must be a JPG, PNG, WebP or GIF.');
        }

        $previousPath = $subject->imagePath();
        $subject->replaceImage($stored->path());

        try {
            $this->transactions->transactional(function () use ($subject): void {
                $this->subjects->save($subject);
            });
        } catch (Throwable $error) {
            $subject->replaceImage($previousPath);
            $this->storage->delete($stored->path());
            throw $error;
        }

        if ($previousPath !== null && $previousPath !== $stored->path()) {
            $this->storage->delete($previousPath);
        }

        return $subject;
    }
}
