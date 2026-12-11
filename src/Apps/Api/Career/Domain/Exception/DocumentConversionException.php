<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Domain\Exception;

use RuntimeException;

final class DocumentConversionException extends RuntimeException
{
    public static function failed(string $reason): self
    {
        return new self('Document conversion failed: ' . $reason);
    }

    public static function unsupported(string $mimeType): self
    {
        return new self('Document type cannot be converted to PDF: ' . $mimeType . '.');
    }
}
