<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Ai\Domain;

use Gaby\Apps\Api\Career\Domain\SubjectFile;

/**
 * Turns the content of an uploaded file into plain text for the AI. The
 * implementation decides which local engine to use (Tesseract, pdftotext,
 * ZipArchive, plain text); Application only sees the capability.
 */
interface FileTextExtractorInterface
{
    /**
     * @param string $absolutePath Absolute path resolved by the file storage.
     */
    public function extract(SubjectFile $file, string $absolutePath): string;
}
