<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Infrastructure\Ocr;

use Gaby\Apps\Api\Career\Domain\OcrTextExtractorInterface;
use Gaby\Shared\Config\Env;
use RuntimeException;
use Symfony\Component\Process\Process;

/**
 * Runs the local Tesseract binary. Arguments are passed as an array so paths
 * with spaces or special characters never reach a shell.
 */
final class TesseractOcrTextExtractor implements OcrTextExtractorInterface
{
    /** @var array<int, string> */
    private const SUPPORTED_MIMES = [
        'image/jpeg',
        'image/png',
        'image/webp',
        'image/gif',
        'image/bmp',
        'image/tiff',
    ];

    /** @var string */
    private $binary;

    /** @var string */
    private $language;

    /** @var float */
    private $timeout;

    public function __construct()
    {
        $this->binary = (string) Env::get('TESSERACT_PATH', 'tesseract');
        $this->language = (string) Env::get('TESSERACT_LANG', 'spa');
        $this->timeout = (float) Env::get('TESSERACT_TIMEOUT', '30');
    }

    public function supports(string $mimeType): bool
    {
        return in_array(strtolower(trim($mimeType)), self::SUPPORTED_MIMES, true);
    }

    public function extract(string $absolutePath): string
    {
        if (!is_file($absolutePath)) {
            throw new RuntimeException('The image file was not found.');
        }

        $process = new Process(
            [$this->binary, $absolutePath, 'stdout', '-l', $this->language],
            null,
            null,
            null,
            $this->timeout
        );
        $process->run();

        if (!$process->isSuccessful()) {
            throw new RuntimeException('OCR could not read the image.');
        }

        $text = trim($process->getOutput());

        if ($text === '') {
            throw new RuntimeException('OCR returned no text.');
        }

        return $text;
    }
}
