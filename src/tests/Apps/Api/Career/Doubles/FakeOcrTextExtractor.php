<?php

declare(strict_types=1);

namespace Gaby\Tests\Apps\Api\Career\Doubles;

use Gaby\Apps\Api\Career\Domain\OcrTextExtractorInterface;
use RuntimeException;

final class FakeOcrTextExtractor implements OcrTextExtractorInterface
{
    /** @var string */
    private $text;

    /** @var bool */
    private $fail;

    /** @var string[] */
    private $paths = [];

    public function __construct(string $text = 'Texto extraído', bool $fail = false)
    {
        $this->text = $text;
        $this->fail = $fail;
    }

    public function supports(string $mimeType): bool
    {
        return strpos(strtolower($mimeType), 'image/') === 0;
    }

    public function extract(string $absolutePath): string
    {
        $this->paths[] = $absolutePath;

        if ($this->fail) {
            throw new RuntimeException('OCR failed.');
        }

        return $this->text;
    }

    /**
     * @return string[]
     */
    public function extractedPaths(): array
    {
        return $this->paths;
    }
}
