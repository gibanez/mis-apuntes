<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Domain;

/**
 * Converts Office documents (doc/docx) to PDF so the app can preview them and
 * extract their text from a stable format. The implementation talks to an
 * external converter (Gotenberg); Application only sees the capability.
 */
interface DocumentToPdfConverterInterface
{
    /**
     * Whether the given MIME type can be converted with the configured engine.
     * Returns false when no converter is configured, so the pipeline degrades
     * gracefully instead of failing every upload.
     */
    public function supports(string $mimeType): bool;

    /**
     * Converts the document and returns the absolute path of a temporary PDF.
     * The caller owns that file and must delete it.
     *
     * @throws \Gaby\Apps\Api\Career\Domain\Exception\DocumentConversionException
     */
    public function convert(string $absolutePath, string $mimeType): string;
}
