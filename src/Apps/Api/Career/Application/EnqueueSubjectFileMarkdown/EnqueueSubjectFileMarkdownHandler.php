<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Application\EnqueueSubjectFileMarkdown;

use Gaby\Apps\Api\Career\Domain\Exception\SubjectFileNotFoundException;
use Gaby\Apps\Api\Career\Domain\Exception\SubjectNotFoundException;
use Gaby\Apps\Api\Career\Domain\SubjectFileMarkdownEnqueuerInterface;
use Gaby\Apps\Api\Career\Domain\SubjectFileRepositoryInterface;
use Gaby\Apps\Api\Career\Domain\SubjectRepositoryInterface;
use InvalidArgumentException;

/**
 * Validates the URL ownership before asking the AI module to (re)generate the
 * Markdown of one file.
 */
final class EnqueueSubjectFileMarkdownHandler
{
    /** @var SubjectRepositoryInterface */
    private $subjects;

    /** @var SubjectFileRepositoryInterface */
    private $files;

    /** @var SubjectFileMarkdownEnqueuerInterface */
    private $enqueuer;

    public function __construct(
        SubjectRepositoryInterface $subjects,
        SubjectFileRepositoryInterface $files,
        SubjectFileMarkdownEnqueuerInterface $enqueuer
    ) {
        $this->subjects = $subjects;
        $this->files = $files;
        $this->enqueuer = $enqueuer;
    }

    public function handle(EnqueueSubjectFileMarkdownCommand $command): void
    {
        if ($this->subjects->findById($command->subjectId) === null) {
            throw SubjectNotFoundException::withId($command->subjectId);
        }

        $file = $this->files->findById($command->fileId);

        if ($file === null || !$file->belongsToSubject($command->subjectId)) {
            throw SubjectFileNotFoundException::withId($command->fileId);
        }

        // Audio has no text to extract: queuing it would only create a task
        // that fails every time.
        if ($file->isAudio()) {
            throw new InvalidArgumentException('Audio files have no text to convert.');
        }

        $this->enqueuer->enqueue($file->id());
    }
}
