<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Application\UploadSubjectImage;

final class UploadSubjectImageCommand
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

    public function __construct(
        string $subjectId,
        string $temporaryPath,
        string $originalName,
        string $mimeType,
        int $sizeBytes
    ) {
        $this->subjectId = $subjectId;
        $this->temporaryPath = $temporaryPath;
        $this->originalName = $originalName;
        $this->mimeType = $mimeType;
        $this->sizeBytes = $sizeBytes;
    }
}
