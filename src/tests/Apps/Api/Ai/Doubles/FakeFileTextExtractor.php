<?php

declare(strict_types=1);

namespace Gaby\Tests\Apps\Api\Ai\Doubles;

use Gaby\Apps\Api\Ai\Domain\Exception\FileTextExtractionException;
use Gaby\Apps\Api\Ai\Domain\FileTextExtractorInterface;
use Gaby\Apps\Api\Career\Domain\SubjectFile;

final class FakeFileTextExtractor implements FileTextExtractorInterface
{
    /** @var string */
    private $text;

    /** @var bool */
    private $fail;

    public function __construct(string $text = 'Texto del archivo para convertir.', bool $fail = false)
    {
        $this->text = $text;
        $this->fail = $fail;
    }

    public function extract(SubjectFile $file, string $absolutePath): string
    {
        if ($this->fail) {
            throw FileTextExtractionException::failed('Extractor unavailable.');
        }

        return $this->text;
    }
}
