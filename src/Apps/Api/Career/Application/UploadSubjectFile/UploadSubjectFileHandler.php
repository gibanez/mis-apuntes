<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Application\UploadSubjectFile;

use Gaby\Apps\Api\Career\Application\ConvertSubjectFileToPdf\ConvertSubjectFileToPdfCommand;
use Gaby\Apps\Api\Career\Application\ConvertSubjectFileToPdf\ConvertSubjectFileToPdfHandler;
use Gaby\Apps\Api\Career\Domain\Exception\SubjectNotFoundException;
use Gaby\Apps\Api\Career\Domain\Exception\SubjectSectionNotFoundException;
use Gaby\Apps\Api\Career\Domain\OcrTextExtractorInterface;
use Gaby\Apps\Api\Career\Domain\SubjectFile;
use Gaby\Apps\Api\Career\Domain\SubjectFileMarkdownEnqueuerInterface;
use Gaby\Apps\Api\Career\Domain\SubjectFileRepositoryInterface;
use Gaby\Apps\Api\Career\Domain\SubjectFileStorageInterface;
use Gaby\Apps\Api\Career\Domain\SubjectRepositoryInterface;
use Gaby\Apps\Api\Career\Domain\SubjectSection;
use Gaby\Apps\Api\Career\Domain\SubjectSectionRepositoryInterface;
use InvalidArgumentException;
use Throwable;

final class UploadSubjectFileHandler
{
    /** @var SubjectRepositoryInterface */
    private $subjects;

    /** @var SubjectFileRepositoryInterface */
    private $files;

    /** @var SubjectSectionRepositoryInterface */
    private $sections;

    /** @var SubjectFileStorageInterface */
    private $storage;

    /** @var OcrTextExtractorInterface|null */
    private $ocr;

    /** @var SubjectFileMarkdownEnqueuerInterface */
    private $markdownEnqueuer;

    /** @var ConvertSubjectFileToPdfHandler|null */
    private $pdfConverter;

    public function __construct(
        SubjectRepositoryInterface $subjects,
        SubjectFileRepositoryInterface $files,
        SubjectSectionRepositoryInterface $sections,
        SubjectFileStorageInterface $storage,
        SubjectFileMarkdownEnqueuerInterface $markdownEnqueuer,
        ?OcrTextExtractorInterface $ocr = null,
        ?ConvertSubjectFileToPdfHandler $pdfConverter = null
    ) {
        $this->subjects = $subjects;
        $this->files = $files;
        $this->sections = $sections;
        $this->storage = $storage;
        $this->markdownEnqueuer = $markdownEnqueuer;
        $this->ocr = $ocr;
        $this->pdfConverter = $pdfConverter;
    }

    public function handle(UploadSubjectFileCommand $command): SubjectFile
    {
        if ($this->subjects->findById($command->subjectId) === null) {
            throw SubjectNotFoundException::withId($command->subjectId);
        }

        $section = null;

        if ($command->sectionId !== null) {
            $section = $this->sections->findById($command->sectionId);

            if ($section === null || !$section->belongsToSubject($command->subjectId)) {
                throw SubjectSectionNotFoundException::withIdForSubject(
                    $command->sectionId,
                    $command->subjectId
                );
            }
        }

        $mimeType = SubjectFile::normalizeMime($command->mimeType, $command->originalName);

        if ($command->sizeBytes <= 0 || $command->sizeBytes > SubjectFile::maxSizeForMime($mimeType)) {
            throw new InvalidArgumentException(SubjectFile::sizeErrorMessage($mimeType));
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

        $ocrText = null;

        if ($this->ocr !== null && $this->ocr->supports($stored->mimeType())) {
            try {
                $ocrText = $this->ocr->extract($this->storage->absolutePath($stored->path()));
            } catch (Throwable $error) {
                // OCR is best-effort: an image still uploads if the engine fails.
                $ocrText = null;
            }
        }

        // Audio never produces text, so it skips the Markdown queue and keeps
        // the status empty instead of leaving a task that can only fail.
        $isAudio = SubjectFile::isAudioMime($stored->mimeType());

        $file = SubjectFile::create(
            $command->subjectId,
            $command->originalName,
            $stored->path(),
            $stored->mimeType(),
            $stored->sizeBytes(),
            $ocrText,
            $isAudio ? null : SubjectFile::MARKDOWN_STATUS_PENDING
        );

        try {
            $this->files->save($file);

            if ($section instanceof SubjectSection) {
                $this->sections->linkFile($section->id(), $file->id());
            }

            // The presentation PDF is best-effort: when no converter is
            // configured (local development) the upload still succeeds.
            if ($this->pdfConverter !== null) {
                try {
                    $converted = $this->pdfConverter->handle(
                        new ConvertSubjectFileToPdfCommand($file->id())
                    );

                    if ($converted !== null) {
                        $file = $converted;
                    }
                } catch (Throwable $error) {
                    // Keep the original file; Markdown extraction may still work.
                }
            }

            // Background work is requested here; the AI call never blocks the upload.
            if (!$isAudio) {
                $this->markdownEnqueuer->enqueue($file->id());
            }
        } catch (Throwable $error) {
            $this->files->delete($file->id());
            $this->storage->delete($stored->path());

            if ($file->pdfPath() !== null) {
                $this->storage->delete($file->pdfPath());
            }

            throw $error;
        }

        return $file;
    }
}
