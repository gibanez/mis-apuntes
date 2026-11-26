<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Domain;

/**
 * Result of moving an uploaded file to its final public location.
 */
final class StoredSubjectFile
{
    /** @var string */
    private $path;

    /** @var string */
    private $mimeType;

    /** @var string */
    private $extension;

    /** @var int */
    private $sizeBytes;

    public function __construct(string $path, string $mimeType, string $extension, int $sizeBytes)
    {
        $this->path = $path;
        $this->mimeType = $mimeType;
        $this->extension = $extension;
        $this->sizeBytes = $sizeBytes;
    }

    public function path(): string
    {
        return $this->path;
    }

    public function mimeType(): string
    {
        return $this->mimeType;
    }

    public function extension(): string
    {
        return $this->extension;
    }

    public function sizeBytes(): int
    {
        return $this->sizeBytes;
    }
}
