<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Application\UpdateSubjectFileMarkdown;

use Gaby\Apps\Api\Career\Domain\Exception\SubjectFileNotFoundException;
use Gaby\Apps\Api\Career\Domain\SubjectFile;
use Gaby\Apps\Api\Career\Domain\SubjectFileRepositoryInterface;
use InvalidArgumentException;

/**
 * Stores a hand-corrected Markdown (the transcription of an audio, or the text
 * extracted from a document). The edited text replaces the generated one and
 * the file is left as `done` so the AI context keeps using it.
 */
final class UpdateSubjectFileMarkdownHandler
{
    /**
     * `subject_files.ai_markdown` is a MEDIUMTEXT (16 MB); reject anything over
     * the column limit instead of failing later with a database error.
     */
    private const MAX_LENGTH = 16000000;

    /** @var SubjectFileRepositoryInterface */
    private $files;

    public function __construct(SubjectFileRepositoryInterface $files)
    {
        $this->files = $files;
    }

    public function handle(UpdateSubjectFileMarkdownCommand $command): SubjectFile
    {
        $file = $this->files->findById($command->fileId);

        if ($file === null || !$file->belongsToSubject($command->subjectId)) {
            throw SubjectFileNotFoundException::withId($command->fileId);
        }

        $markdown = trim($command->markdown);

        if ($markdown === '') {
            throw new InvalidArgumentException('The Markdown content is required.');
        }

        if (strlen($markdown) > self::MAX_LENGTH) {
            throw new InvalidArgumentException('The Markdown content is too long.');
        }

        $updated = $file->withAiMarkdownState($markdown, SubjectFile::MARKDOWN_STATUS_DONE);
        $this->files->save($updated);

        return $updated;
    }
}
