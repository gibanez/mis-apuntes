<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Domain;

/**
 * Extracts plain text from an image file. Implementations wrap an external
 * engine (Tesseract); the domain only knows the capability.
 */
interface OcrTextExtractorInterface
{
    public function supports(string $mimeType): bool;

    /**
     * @param string $absolutePath Absolute path of the file on disk.
     */
    public function extract(string $absolutePath): string;
}
