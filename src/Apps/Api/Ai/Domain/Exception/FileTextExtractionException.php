<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Ai\Domain\Exception;

use RuntimeException;

final class FileTextExtractionException extends RuntimeException
{
    public static function unsupported(string $mimeType): self
    {
        return new self('No text could be extracted from a file of type ' . $mimeType . '.');
    }

    public static function failed(string $reason): self
    {
        return new self('Text extraction failed: ' . $reason);
    }
}
