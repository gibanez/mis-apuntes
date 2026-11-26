<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Domain\Exception;

use RuntimeException;

final class OcrExtractionException extends RuntimeException
{
    public static function unsupportedFile(): self
    {
        return new self('OCR only supports image files.');
    }

    public static function failed(): self
    {
        return new self('Text could not be extracted from the image.');
    }
}
