<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Ai\Application\GenerateFileMarkdown;

use Gaby\Apps\Api\Ai\Domain\MarkdownConverterInterface;
use Gaby\Apps\Api\Ai\Domain\FileTextExtractorInterface;
use Gaby\Apps\Api\Career\Domain\Exception\SubjectFileNotFoundException;
use Gaby\Apps\Api\Career\Domain\SubjectFileRepositoryInterface;
use Gaby\Apps\Api\Career\Domain\SubjectFileStorageInterface;

/**
 * Converts the whole text extracted from an uploaded file to Markdown. The
 * conversion is deterministic so no content is summarized or dropped.
 */
final class GenerateFileMarkdownHandler
{
    /** @var SubjectFileRepositoryInterface */
    private $files;

    /** @var SubjectFileStorageInterface */
    private $storage;

    /** @var FileTextExtractorInterface */
    private $extractor;

    /** @var MarkdownConverterInterface */
    private $converter;

    public function __construct(
        SubjectFileRepositoryInterface $files,
        SubjectFileStorageInterface $storage,
        FileTextExtractorInterface $extractor,
        MarkdownConverterInterface $converter
    ) {
        $this->files = $files;
        $this->storage = $storage;
        $this->extractor = $extractor;
        $this->converter = $converter;
    }

    public function handle(GenerateFileMarkdownCommand $command): string
    {
        $file = $this->files->findById($command->fileId);

        if ($file === null) {
            throw SubjectFileNotFoundException::withId($command->fileId);
        }

        $text = $this->extractor->extract($file, $this->storage->absolutePath($file->path()));

        return $this->converter->convert($text, $file->originalName());
    }
}
