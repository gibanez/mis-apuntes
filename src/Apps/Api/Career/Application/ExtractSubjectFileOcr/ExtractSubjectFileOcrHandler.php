<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Application\ExtractSubjectFileOcr;

use Gaby\Apps\Api\Career\Domain\Exception\OcrExtractionException;
use Gaby\Apps\Api\Career\Domain\Exception\SubjectFileNotFoundException;
use Gaby\Apps\Api\Career\Domain\OcrTextExtractorInterface;
use Gaby\Apps\Api\Career\Domain\SubjectFile;
use Gaby\Apps\Api\Career\Domain\SubjectFileRepositoryInterface;
use Gaby\Apps\Api\Career\Domain\SubjectFileStorageInterface;
use Throwable;

final class ExtractSubjectFileOcrHandler
{
    /** @var SubjectFileRepositoryInterface */
    private $files;

    /** @var SubjectFileStorageInterface */
    private $storage;

    /** @var OcrTextExtractorInterface */
    private $ocr;

    public function __construct(
        SubjectFileRepositoryInterface $files,
        SubjectFileStorageInterface $storage,
        OcrTextExtractorInterface $ocr
    ) {
        $this->files = $files;
        $this->storage = $storage;
        $this->ocr = $ocr;
    }

    public function handle(ExtractSubjectFileOcrCommand $command): SubjectFile
    {
        $file = $this->files->findById($command->fileId);

        if ($file === null || !$file->belongsToSubject($command->subjectId)) {
            throw SubjectFileNotFoundException::withId($command->fileId);
        }

        if (!$this->ocr->supports($file->mimeType())) {
            throw OcrExtractionException::unsupportedFile();
        }

        try {
            $text = $this->ocr->extract($this->storage->absolutePath($file->path()));
        } catch (Throwable $error) {
            throw OcrExtractionException::failed();
        }

        $updated = $file->withOcrText($text);
        $this->files->save($updated);

        return $updated;
    }
}
