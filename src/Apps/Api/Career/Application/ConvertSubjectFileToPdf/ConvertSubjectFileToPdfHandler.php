<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Application\ConvertSubjectFileToPdf;

use Gaby\Apps\Api\Career\Domain\DocumentToPdfConverterInterface;
use Gaby\Apps\Api\Career\Domain\Exception\SubjectFileNotFoundException;
use Gaby\Apps\Api\Career\Domain\SubjectFile;
use Gaby\Apps\Api\Career\Domain\SubjectFileRepositoryInterface;
use Gaby\Apps\Api\Career\Domain\SubjectFileStorageInterface;

/**
 * Produces (once) the PDF version of an Office document and stores it next to
 * the original. The PDF is what the panel shows and what the Markdown pipeline
 * reads, so a legacy .doc can be read without losing its layout.
 *
 * Returns null when the file type has no converter (images, PDFs, audio…) or
 * when no converter is configured.
 */
final class ConvertSubjectFileToPdfHandler
{
    /** @var SubjectFileRepositoryInterface */
    private $files;

    /** @var SubjectFileStorageInterface */
    private $storage;

    /** @var DocumentToPdfConverterInterface */
    private $converter;

    public function __construct(
        SubjectFileRepositoryInterface $files,
        SubjectFileStorageInterface $storage,
        DocumentToPdfConverterInterface $converter
    ) {
        $this->files = $files;
        $this->storage = $storage;
        $this->converter = $converter;
    }

    public function handle(ConvertSubjectFileToPdfCommand $command): ?SubjectFile
    {
        $file = $this->files->findById($command->fileId);

        if ($file === null) {
            throw SubjectFileNotFoundException::withId($command->fileId);
        }

        if (!$this->converter->supports($file->mimeType())) {
            return null;
        }

        // Idempotent: retries and re-enqueues reuse the PDF already generated.
        if ($file->pdfPath() !== null) {
            return $file;
        }

        $temporaryPath = $this->converter->convert(
            $this->storage->absolutePath($file->path()),
            $file->mimeType()
        );

        try {
            $sizeBytes = (int) @filesize($temporaryPath);
            $stored = $this->storage->store(
                $file->subjectId(),
                $temporaryPath,
                $this->pdfName($file),
                'application/pdf',
                $sizeBytes > 0 ? $sizeBytes : 1
            );
        } finally {
            if (is_file($temporaryPath)) {
                unlink($temporaryPath);
            }
        }

        $converted = $file->withPdfPath($stored->path());

        try {
            $this->files->save($converted);
        } catch (\Throwable $error) {
            // Do not leave an orphan PDF on disk when the row cannot be saved.
            $this->storage->delete($stored->path());
            throw $error;
        }

        return $converted;
    }

    private function pdfName(SubjectFile $file): string
    {
        $base = pathinfo($file->originalName(), PATHINFO_FILENAME);

        return ($base === '' ? 'document' : $base) . '.pdf';
    }
}
