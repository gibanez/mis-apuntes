<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Application\UploadSubjectFile;

/**
 * Uploads a file into a subject. When sectionId is present the file is also
 * linked to that section, which must belong to the same subject.
 */
final class UploadSubjectFileCommand
{
    /** @var string */
    public $subjectId;

    /** @var string */
    public $temporaryPath;

    /** @var string */
    public $originalName;

    /** @var string */
    public $mimeType;

    /** @var int */
    public $sizeBytes;

    /** @var string|null */
    public $sectionId;

    public function __construct(
        string $subjectId,
        string $temporaryPath,
        string $originalName,
        string $mimeType,
        int $sizeBytes,
        ?string $sectionId = null
    ) {
        $this->subjectId = $subjectId;
        $this->temporaryPath = $temporaryPath;
        $this->originalName = $originalName;
        $this->mimeType = $mimeType;
        $this->sizeBytes = $sizeBytes;
        $this->sectionId = $sectionId;
    }
}
