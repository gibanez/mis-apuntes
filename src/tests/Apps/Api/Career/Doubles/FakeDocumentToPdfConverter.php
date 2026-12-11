<?php

declare(strict_types=1);

namespace Gaby\Tests\Apps\Api\Career\Doubles;

use Gaby\Apps\Api\Career\Domain\DocumentToPdfConverterInterface;
use Gaby\Apps\Api\Career\Domain\Exception\DocumentConversionException;
use Gaby\Apps\Api\Career\Domain\SubjectFile;

/**
 * Returns a real temporary PDF so the handlers exercise the same cleanup path
 * they use against Gotenberg, without any network or binary dependency.
 */
final class FakeDocumentToPdfConverter implements DocumentToPdfConverterInterface
{
    /** @var bool */
    private $enabled;

    /** @var bool */
    private $fail;

    /** @var string[] */
    private $created = [];

    /** @var string[] */
    public $convertedMimes = [];

    public function __construct(bool $enabled = true, bool $fail = false)
    {
        $this->enabled = $enabled;
        $this->fail = $fail;
    }

    public function supports(string $mimeType): bool
    {
        return $this->enabled && SubjectFile::isWordMime($mimeType);
    }

    public function convert(string $absolutePath, string $mimeType): string
    {
        $this->convertedMimes[] = $mimeType;

        if ($this->fail) {
            throw DocumentConversionException::failed('Fake converter failure.');
        }

        $path = (string) tempnam(sys_get_temp_dir(), 'fake-doc2pdf-');
        $pdfPath = $path . '.pdf';
        @unlink($path);

        file_put_contents($pdfPath, "%PDF-1.4\n1 0 obj\n<<>>\nendobj\n%%EOF\n");
        $this->created[] = $pdfPath;

        return $pdfPath;
    }

    public function createdPaths(): array
    {
        return $this->created;
    }
}
