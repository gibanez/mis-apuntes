<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Infrastructure\Conversion;

use Gaby\Apps\Api\Career\Domain\DocumentToPdfConverterInterface;
use Gaby\Apps\Api\Career\Domain\Exception\DocumentConversionException;
use Gaby\Apps\Api\Career\Domain\SubjectFile;
use Gaby\Shared\Config\Env;

/**
 * Converts Word documents with a Gotenberg service (LibreOffice behind an HTTP
 * API). Running LibreOffice in its own container keeps the PHP image stock and
 * the deploy as a plain `git pull`.
 *
 * Configured with DOC_TO_PDF_URL (for example http://convert:3000). When the
 * variable is empty the converter reports `supports() === false` and the rest
 * of the pipeline keeps working exactly as before.
 */
final class GotenbergDocumentToPdfConverter implements DocumentToPdfConverterInterface
{
    public function supports(string $mimeType): bool
    {
        return $this->baseUrl() !== '' && SubjectFile::isWordMime($mimeType);
    }

    public function convert(string $absolutePath, string $mimeType): string
    {
        if (!$this->supports($mimeType)) {
            throw DocumentConversionException::unsupported($mimeType);
        }

        if (!is_file($absolutePath)) {
            throw DocumentConversionException::failed('The file was not found on disk.');
        }

        if (!function_exists('curl_init')) {
            throw DocumentConversionException::failed('The curl extension is not available.');
        }

        $pdf = $this->post($absolutePath);

        if (strncmp($pdf, '%PDF-', 5) !== 0) {
            throw DocumentConversionException::failed('The converter did not return a PDF.');
        }

        $temporaryPath = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR)
            . DIRECTORY_SEPARATOR . 'doc2pdf-' . bin2hex(random_bytes(8)) . '.pdf';

        if (@file_put_contents($temporaryPath, $pdf) === false) {
            throw DocumentConversionException::failed('The converted PDF could not be written.');
        }

        return $temporaryPath;
    }

    private function post(string $absolutePath): string
    {
        $endpoint = rtrim($this->baseUrl(), '/') . '/forms/libreoffice/convert';
        $timeout = max(5, (int) Env::get('DOC_TO_PDF_TIMEOUT', '120'));

        $handle = curl_init($endpoint);

        if ($handle === false) {
            throw DocumentConversionException::failed('The HTTP client could not be created.');
        }

        curl_setopt_array($handle, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => [
                'files' => new \CURLFile($absolutePath, 'application/octet-stream', basename($absolutePath)),
            ],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_HTTPHEADER => ['Accept: application/pdf'],
        ]);

        $body = curl_exec($handle);
        $status = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
        $error = curl_error($handle);
        curl_close($handle);

        if ($body === false) {
            throw DocumentConversionException::failed(
                $error !== '' ? $error : 'The converter did not respond.'
            );
        }

        if ($status < 200 || $status >= 300) {
            throw DocumentConversionException::failed('The converter responded with HTTP ' . $status . '.');
        }

        return (string) $body;
    }

    private function baseUrl(): string
    {
        $url = Env::get('DOC_TO_PDF_URL', '');

        return $url === null ? '' : trim($url);
    }
}
