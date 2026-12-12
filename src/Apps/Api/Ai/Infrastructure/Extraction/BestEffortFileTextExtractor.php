<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Ai\Infrastructure\Extraction;

use Gaby\Apps\Api\Ai\Domain\AudioTranscriberInterface;
use Gaby\Apps\Api\Ai\Domain\Exception\FileTextExtractionException;
use Gaby\Apps\Api\Ai\Domain\FileTextExtractorInterface;
use Gaby\Apps\Api\Career\Domain\OcrTextExtractorInterface;
use Gaby\Apps\Api\Career\Domain\SubjectFile;
use Gaby\Apps\Api\Career\Domain\SubjectFileStorageInterface;
use Gaby\Shared\Config\Env;
use Symfony\Component\Process\Process;
use Throwable;
use ZipArchive;

/**
 * Best-effort text extraction with the tools available on the server:
 * already stored OCR, audio transcription (ffmpeg + whisper), Tesseract for
 * images, plain text, pdftotext for PDFs and ZipArchive for the OOXML formats
 * (docx/xlsx/pptx). Legacy binary Office files and ZIPs cannot be read and
 * fail the task with a clear reason.
 */
final class BestEffortFileTextExtractor implements FileTextExtractorInterface
{
    /** @var array<int, string> */
    private const TEXT_MIMES = [
        'text/plain',
        'text/markdown',
        'text/csv',
        'application/json',
        'text/xml',
        'application/xml',
    ];

    /** @var OcrTextExtractorInterface */
    private $ocr;

    /** @var SubjectFileStorageInterface */
    private $storage;

    /** @var AudioTranscriberInterface */
    private $audio;

    public function __construct(
        OcrTextExtractorInterface $ocr,
        SubjectFileStorageInterface $storage,
        AudioTranscriberInterface $audio
    ) {
        $this->ocr = $ocr;
        $this->storage = $storage;
        $this->audio = $audio;
    }

    public function extract(SubjectFile $file, string $absolutePath): string
    {
        $ocrText = $file->ocrText();

        if ($ocrText !== null && trim($ocrText) !== '') {
            return trim($ocrText);
        }

        $mime = strtolower(trim($file->mimeType()));

        if ($this->audio->supports($mime)) {
            try {
                return $this->clean($this->audio->transcribe($absolutePath));
            } catch (Throwable $error) {
                throw FileTextExtractionException::failed('Transcription: ' . $error->getMessage());
            }
        }

        if ($this->ocr->supports($mime)) {
            try {
                return $this->clean($this->ocr->extract($absolutePath));
            } catch (Throwable $error) {
                throw FileTextExtractionException::failed('OCR: ' . $error->getMessage());
            }
        }

        if (in_array($mime, self::TEXT_MIMES, true)) {
            return $this->extractPlainText($absolutePath);
        }

        if ($mime === 'application/pdf') {
            return $this->extractPdf($absolutePath);
        }

        if (SubjectFile::isWordMime($mime)) {
            return $this->extractWord($file, $absolutePath, $mime);
        }

        if (in_array($mime, $this->officeMimes(), true)) {
            return $this->extractOffice($absolutePath, $mime);
        }

        throw FileTextExtractionException::unsupported($file->mimeType());
    }

    /**
     * Word files are read from the PDF generated on upload: it preserves the
     * layout and pdftotext handles it. OOXML documents (docx) still work with
     * ZipArchive when the converter is disabled; legacy .doc needs the PDF.
     */
    private function extractWord(SubjectFile $file, string $absolutePath, string $mime): string
    {
        if ($file->pdfPath() !== null) {
            return $this->extractPdf($this->storage->absolutePath($file->pdfPath()));
        }

        if ($mime === SubjectFile::MIME_DOCX) {
            return $this->extractOffice($absolutePath, $mime);
        }

        throw FileTextExtractionException::failed(
            'The .doc file needs PDF conversion, which is not available in this environment.'
        );
    }

    private function extractPlainText(string $absolutePath): string
    {
        if (!is_file($absolutePath)) {
            throw FileTextExtractionException::failed('The file was not found on disk.');
        }

        $text = file_get_contents($absolutePath);

        if ($text === false || trim($text) === '') {
            throw FileTextExtractionException::failed('The file has no readable text.');
        }

        return $this->clean($text);
    }

    private function extractPdf(string $absolutePath): string
    {
        if (!is_file($absolutePath)) {
            throw FileTextExtractionException::failed('The file was not found on disk.');
        }

        $binary = (string) Env::get('PDFTOTEXT_PATH', 'pdftotext');
        $timeout = (float) Env::get('PDFTOTEXT_TIMEOUT', '45');
        $process = new Process([$binary, '-layout', $absolutePath, '-'], null, null, null, $timeout);
        $process->run();

        if (!$process->isSuccessful()) {
            throw FileTextExtractionException::failed(
                'pdftotext is not installed or could not read the PDF.'
            );
        }

        $text = $process->getOutput();

        if (trim($text) === '') {
            throw FileTextExtractionException::failed('The PDF has no extractable text (it may be scanned).');
        }

        return $this->clean($text);
    }

    /**
     * @return array<int, string>
     */
    private function officeMimes(): array
    {
        return [
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'application/vnd.openxmlformats-officedocument.presentationml.presentation',
        ];
    }

    private function extractOffice(string $absolutePath, string $mime): string
    {
        if (!class_exists('ZipArchive')) {
            throw FileTextExtractionException::failed('ZIP support is not available on the server.');
        }

        $zip = new ZipArchive();

        if ($zip->open($absolutePath) !== true) {
            throw FileTextExtractionException::failed('The Office file could not be opened.');
        }

        try {
            if ($mime === 'application/vnd.openxmlformats-officedocument.wordprocessingml.document') {
                return $this->extractDocx($zip);
            }

            if ($mime === 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet') {
                return $this->extractXlsx($zip);
            }

            return $this->extractPptx($zip);
        } catch (FileTextExtractionException $error) {
            throw $error;
        } catch (Throwable $error) {
            throw FileTextExtractionException::failed($error->getMessage());
        } finally {
            $zip->close();
        }
    }

    private function extractDocx(ZipArchive $zip): string
    {
        $xml = $zip->getFromName('word/document.xml');

        if ($xml === false || $xml === '') {
            throw FileTextExtractionException::failed('The Word document has no readable body.');
        }

        $text = preg_replace('#</w:p>#', "\n", $xml) ?? $xml;
        $text = preg_replace('#<w:tab[^>]*/>#', "\t", $text) ?? $text;
        $text = preg_replace('#<w:br[^>]*/>#', "\n", $text) ?? $text;

        return $this->clean(strip_tags($text));
    }

    private function extractXlsx(ZipArchive $zip): string
    {
        $shared = [];
        $sharedXml = $zip->getFromName('xl/sharedStrings.xml');

        if ($sharedXml !== false && preg_match_all('#<si\b.*?</si>#s', $sharedXml, $items) > 0) {
            foreach ($items[0] as $item) {
                preg_match_all('#<t\b[^>]*>(.*?)</t>#s', $item, $parts);
                $shared[] = $this->decode(implode('', $parts[1]));
            }
        }

        $lines = [];

        for ($index = 1; $index <= 200; $index++) {
            $sheet = $zip->getFromName('xl/worksheets/sheet' . $index . '.xml');

            if ($sheet === false || $sheet === '') {
                break;
            }

            if (preg_match_all('#<row\b.*?</row>#s', $sheet, $rows) === 0) {
                continue;
            }

            foreach ($rows[0] as $row) {
                preg_match_all('#<c\b([^>]*)>(.*?)</c>#s', $row, $cells, PREG_SET_ORDER);
                $values = [];

                foreach ($cells as $cell) {
                    $attributes = $cell[1];
                    $content = $cell[2];

                    if (strpos($attributes, 't="s"') !== false
                        && preg_match('#<v>(.*?)</v>#s', $content, $value) === 1
                    ) {
                        $position = (int) $value[1];
                        $values[] = isset($shared[$position]) ? $shared[$position] : '';
                        continue;
                    }

                    if (preg_match('#<t\b[^>]*>(.*?)</t>#s', $content, $inline) === 1) {
                        $values[] = $this->decode($inline[1]);
                        continue;
                    }

                    if (preg_match('#<v>(.*?)</v>#s', $content, $value) === 1) {
                        $values[] = $this->decode($value[1]);
                    }
                }

                if (count($values) > 0) {
                    $lines[] = implode(' | ', $values);
                }
            }
        }

        if (count($lines) === 0) {
            throw FileTextExtractionException::failed('The spreadsheet has no readable cells.');
        }

        return $this->clean(implode("\n", $lines));
    }

    private function extractPptx(ZipArchive $zip): string
    {
        $slides = [];

        for ($index = 1; $index <= 200; $index++) {
            $slide = $zip->getFromName('ppt/slides/slide' . $index . '.xml');

            if ($slide === false || $slide === '') {
                break;
            }

            if (preg_match_all('#<a:t>(.*?)</a:t>#s', $slide, $texts) > 0) {
                $slides[] = implode(' ', array_map([$this, 'decode'], $texts[1]));
            }
        }

        if (count($slides) === 0) {
            throw FileTextExtractionException::failed('The presentation has no readable text.');
        }

        return $this->clean(implode("\n", $slides));
    }

    private function decode(string $text): string
    {
        return html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    private function clean(string $text): string
    {
        $text = $this->decode($text);
        $text = preg_replace("/[\t ]+/u", ' ', $text) ?? $text;
        $text = preg_replace("/\n{3,}/", "\n\n", $text) ?? $text;

        $lines = array_map('trim', explode("\n", $text));
        $lines = array_values(array_filter($lines, static function (string $line): bool {
            return $line !== '';
        }));

        $clean = trim(implode("\n", $lines));

        if ($clean === '') {
            throw FileTextExtractionException::failed('No text could be extracted from the file.');
        }

        return $clean;
    }
}
