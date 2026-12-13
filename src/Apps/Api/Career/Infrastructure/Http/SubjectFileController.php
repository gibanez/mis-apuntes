<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Infrastructure\Http;

use Gaby\Apps\Api\Career\Application\DeleteSubjectFile\DeleteSubjectFileCommand;
use Gaby\Apps\Api\Career\Application\DeleteSubjectFile\DeleteSubjectFileHandler;
use Gaby\Apps\Api\Career\Application\EnqueueSubjectFileMarkdown\EnqueueSubjectFileMarkdownCommand;
use Gaby\Apps\Api\Career\Application\EnqueueSubjectFileMarkdown\EnqueueSubjectFileMarkdownHandler;
use Gaby\Apps\Api\Career\Application\ExtractSubjectFileOcr\ExtractSubjectFileOcrCommand;
use Gaby\Apps\Api\Career\Application\ExtractSubjectFileOcr\ExtractSubjectFileOcrHandler;
use Gaby\Apps\Api\Career\Application\ListSubjectFiles\ListSubjectFilesHandler;
use Gaby\Apps\Api\Career\Application\ListSubjectFiles\ListSubjectFilesQuery;
use Gaby\Apps\Api\Career\Application\UpdateSubjectFileMarkdown\UpdateSubjectFileMarkdownCommand;
use Gaby\Apps\Api\Career\Application\UpdateSubjectFileMarkdown\UpdateSubjectFileMarkdownHandler;
use Gaby\Apps\Api\Career\Application\UploadSubjectFile\UploadSubjectFileCommand;
use Gaby\Apps\Api\Career\Application\UploadSubjectFile\UploadSubjectFileHandler;
use Gaby\Apps\Api\Career\Application\Ownership\OwnershipResolver;
use Gaby\Apps\Api\Career\Domain\Exception\OcrExtractionException;
use Gaby\Apps\Api\Career\Domain\Exception\SubjectFileNotFoundException;
use Gaby\Apps\Api\Career\Domain\Exception\SubjectNotFoundException;
use Gaby\Apps\Api\Career\Domain\Exception\SubjectSectionNotFoundException;
use Gaby\Apps\Api\Career\Domain\SubjectFile;
use Gaby\Apps\Api\Career\Domain\SubjectFileStorageInterface;
use Gaby\Shared\Http\ByteRange;
use Gaby\Shared\Http\JsonResponseTrait;
use Gaby\Shared\Http\RequestInputTrait;
use InvalidArgumentException;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use RuntimeException;

final class SubjectFileController
{
    use JsonResponseTrait;
    use RequestInputTrait;

    /** @var UploadSubjectFileHandler */
    private $upload;

    /** @var ListSubjectFilesHandler */
    private $listFiles;

    /** @var DeleteSubjectFileHandler */
    private $deleteFile;

    /** @var ExtractSubjectFileOcrHandler */
    private $extractOcr;

    /** @var EnqueueSubjectFileMarkdownHandler */
    private $enqueueMarkdown;

    /** @var UpdateSubjectFileMarkdownHandler */
    private $updateMarkdown;

    /** @var OwnershipResolver */
    private $ownership;

    /** @var SubjectFileStorageInterface */
    private $storage;

    public function __construct(
        UploadSubjectFileHandler $upload,
        ListSubjectFilesHandler $listFiles,
        DeleteSubjectFileHandler $deleteFile,
        ExtractSubjectFileOcrHandler $extractOcr,
        EnqueueSubjectFileMarkdownHandler $enqueueMarkdown,
        UpdateSubjectFileMarkdownHandler $updateMarkdown,
        OwnershipResolver $ownership,
        SubjectFileStorageInterface $storage
    ) {
        $this->upload = $upload;
        $this->listFiles = $listFiles;
        $this->deleteFile = $deleteFile;
        $this->extractOcr = $extractOcr;
        $this->enqueueMarkdown = $enqueueMarkdown;
        $this->updateMarkdown = $updateMarkdown;
        $this->ownership = $ownership;
        $this->storage = $storage;
    }

    public function listAll(Request $request, Response $response, array $args): Response
    {
        $files = $this->listFiles->handle(new ListSubjectFilesQuery(null, $this->userId($request)));

        return $this->json($response, [
            'files' => array_map(function (SubjectFile $file): array {
                return $file->toArray();
            }, $files),
        ]);
    }

    public function list(Request $request, Response $response, array $args): Response
    {
        try {
            $files = $this->listFiles->handle(new ListSubjectFilesQuery($this->resolveSubjectId($this->userId($request), (string) $args['subjectId'])));
        } catch (SubjectNotFoundException $error) {
            return $this->json($response, ['error' => $error->getMessage()], 404);
        }

        return $this->json($response, [
            'files' => array_map(function (SubjectFile $file): array {
                return $file->toArray();
            }, $files),
        ]);
    }

    public function download(Request $request, Response $response, array $args): Response
    {
        try {
            $file = $this->ownership->file(
                $this->userId($request),
                (string) $args['subjectId'],
                (string) $args['fileId']
            );
        } catch (SubjectNotFoundException | SubjectFileNotFoundException $error) {
            return $this->json($response, ['error' => $error->getMessage()], 404);
        }

        $absolutePath = $this->storage->absolutePath($file->path());

        if (!is_file($absolutePath)) {
            return $this->json($response, ['error' => 'The file is no longer available.'], 404);
        }

        // Audio tags (and iOS Safari in particular) need byte ranges to seek
        // and, in some cases, to play at all.
        return $this->streamFile(
            $request,
            $response,
            $absolutePath,
            $file->mimeType(),
            $file->originalName()
        );
    }

    /**
     * Serves the PDF generated from a Word document. It is a derived artifact
     * of the same row, so it is only available when the conversion ran.
     */
    public function downloadPdf(Request $request, Response $response, array $args): Response
    {
        try {
            $file = $this->ownership->file(
                $this->userId($request),
                (string) $args['subjectId'],
                (string) $args['fileId']
            );
        } catch (SubjectNotFoundException | SubjectFileNotFoundException $error) {
            return $this->json($response, ['error' => $error->getMessage()], 404);
        }

        if ($file->pdfPath() === null) {
            return $this->json($response, ['error' => 'The PDF version is not available.'], 404);
        }

        $absolutePath = $this->storage->absolutePath($file->pdfPath());

        if (!is_file($absolutePath)) {
            return $this->json($response, ['error' => 'The PDF version is no longer available.'], 404);
        }

        return $this->streamFile(
            $request,
            $response,
            $absolutePath,
            'application/pdf',
            $this->pdfName($file)
        );
    }

    private function pdfName(SubjectFile $file): string
    {
        $base = pathinfo($file->originalName(), PATHINFO_FILENAME);

        return ($base === '' ? 'document' : $base) . '.pdf';
    }

    /**
     * Serves the file honouring a single `Range` request; anything else falls
     * back to the full body.
     */
    private function streamFile(
        Request $request,
        Response $response,
        string $absolutePath,
        string $mimeType,
        string $downloadName
    ): Response {
        $size = (int) filesize($absolutePath);
        $range = ByteRange::parse($request->getHeaderLine('Range'), $size);

        if ($range === false) {
            return $response
                ->withStatus(416)
                ->withHeader('Content-Range', 'bytes */' . $size);
        }

        $start = 0;
        $end = $size > 0 ? $size - 1 : 0;
        $status = 200;

        if ($range instanceof ByteRange) {
            $start = $range->start();
            $end = $range->end();
            $status = 206;
        }

        $length = $size > 0 ? $end - $start + 1 : 0;

        $response = $response
            ->withStatus($status)
            ->withHeader('Content-Type', $this->contentTypeFor($mimeType))
            ->withHeader('Content-Disposition', "inline; filename*=UTF-8''" . rawurlencode($downloadName))
            ->withHeader('Cache-Control', 'private, no-store')
            ->withHeader('Accept-Ranges', 'bytes')
            ->withHeader('Content-Length', (string) $length);

        if ($status === 206) {
            $response = $response->withHeader('Content-Range', $range->contentRange($size));
        }

        if ($length === 0) {
            return $response;
        }

        $handle = fopen($absolutePath, 'rb');

        if ($handle === false) {
            return $this->json($response, ['error' => 'The file could not be read.'], 500);
        }

        try {
            if ($start > 0) {
                fseek($handle, $start);
            }

            $remaining = $length;

            while ($remaining > 0 && !feof($handle)) {
                $chunk = fread($handle, (int) min(65536, $remaining));

                if ($chunk === false || $chunk === '') {
                    break;
                }

                $response->getBody()->write($chunk);
                $remaining -= strlen($chunk);
            }
        } finally {
            fclose($handle);
        }

        return $response;
    }

    /** Browsers only accept the canonical audio MIME types. */
    private function contentTypeFor(string $mimeType): string
    {
        $mime = strtolower(trim($mimeType));

        if ($mime === 'audio/x-m4a' || $mime === 'audio/m4a') {
            return 'audio/mp4';
        }

        if ($mime === 'audio/mp3') {
            return 'audio/mpeg';
        }

        return $mimeType;
    }

    public function upload(Request $request, Response $response, array $args): Response
    {
        try {
            $fileData = $this->readUploadedFile();
            $body = $request->getParsedBody();
            $sectionId = $this->optionalString(is_array($body) ? $body : [], 'sectionId');
            $subjectId = $this->resolveSubjectId($this->userId($request), (string) $args['subjectId']);

            if ($sectionId !== null) {
                $sectionId = $this->resolveSectionId($this->userId($request), $subjectId, $sectionId);
            }

            $file = $this->upload->handle(new UploadSubjectFileCommand(
                $subjectId,
                $fileData['temporaryPath'],
                $fileData['originalName'],
                $fileData['mimeType'],
                $fileData['sizeBytes'],
                $sectionId
            ));
        } catch (InvalidArgumentException $error) {
            return $this->json($response, ['error' => $error->getMessage()], 422);
        } catch (SubjectNotFoundException | SubjectSectionNotFoundException $error) {
            return $this->json($response, ['error' => $error->getMessage()], 404);
        } catch (RuntimeException $error) {
            return $this->json($response, ['error' => 'The file could not be stored.'], 500);
        }

        return $this->json($response, ['file' => $file->toArray()], 201);
    }

    public function extractOcr(Request $request, Response $response, array $args): Response
    {
        try {
            $file = $this->extractOcr->handle(new ExtractSubjectFileOcrCommand(
                $this->resolveSubjectId($this->userId($request), (string) $args['subjectId']),
                (string) $args['fileId']
            ));
        } catch (SubjectNotFoundException | SubjectFileNotFoundException $error) {
            return $this->json($response, ['error' => $error->getMessage()], 404);
        } catch (OcrExtractionException $error) {
            return $this->json($response, ['error' => $error->getMessage()], 422);
        } catch (RuntimeException $error) {
            return $this->json($response, ['error' => 'OCR is not available.'], 500);
        }

        return $this->json($response, ['file' => $file->toArray()]);
    }

    public function generateMarkdown(Request $request, Response $response, array $args): Response
    {
        try {
            $this->enqueueMarkdown->handle(new EnqueueSubjectFileMarkdownCommand(
                $this->resolveSubjectId($this->userId($request), (string) $args['subjectId']),
                (string) $args['fileId']
            ));
        } catch (SubjectNotFoundException | SubjectFileNotFoundException $error) {
            return $this->json($response, ['error' => $error->getMessage()], 404);
        } catch (InvalidArgumentException $error) {
            return $this->json($response, ['error' => $error->getMessage()], 422);
        }

        return $this->json($response, ['queued' => true], 202);
    }

    /**
     * Replaces the generated Markdown with the text corrected by the user
     * (typically a bad word in an audio transcription).
     */
    public function updateMarkdown(Request $request, Response $response, array $args): Response
    {
        try {
            $body = $request->getParsedBody();
            $markdown = $this->requireString(is_array($body) ? $body : [], 'markdown');

            $file = $this->updateMarkdown->handle(new UpdateSubjectFileMarkdownCommand(
                $this->resolveSubjectId($this->userId($request), (string) $args['subjectId']),
                (string) $args['fileId'],
                $markdown
            ));
        } catch (InvalidArgumentException $error) {
            return $this->json($response, ['error' => $error->getMessage()], 422);
        } catch (SubjectNotFoundException | SubjectFileNotFoundException $error) {
            return $this->json($response, ['error' => $error->getMessage()], 404);
        }

        return $this->json($response, ['file' => $file->toArray()]);
    }

    public function delete(Request $request, Response $response, array $args): Response
    {
        try {
            $this->deleteFile->handle(new DeleteSubjectFileCommand(
                $this->resolveSubjectId($this->userId($request), (string) $args['subjectId']),
                (string) $args['fileId']
            ));
        } catch (SubjectNotFoundException | SubjectFileNotFoundException $error) {
            return $this->json($response, ['error' => $error->getMessage()], 404);
        }

        return $response->withStatus(204);
    }

    private function userId(Request $request): string
    {
        return (string) $request->getAttribute('userId');
    }

    private function resolveSubjectId(string $userId, string $idOrSlug): string
    {
        return $this->ownership->subject($userId, $idOrSlug)->id();
    }

    private function resolveSectionId(string $userId, string $subjectId, string $idOrSlug): string
    {
        return $this->ownership->section($userId, $subjectId, $idOrSlug)->id();
    }

    /**
     * @return array<string, mixed>
     */
    private function readUploadedFile(): array
    {
        $file = isset($_FILES['file']) ? $_FILES['file'] : null;

        if (!is_array($file) || !isset($file['error'], $file['tmp_name'], $file['name'], $file['size'])) {
            throw new InvalidArgumentException('A file is required.');
        }

        if (is_array($file['error']) || (int) $file['error'] !== UPLOAD_ERR_OK) {
            throw new InvalidArgumentException('The file could not be uploaded.');
        }

        $temporaryPath = (string) $file['tmp_name'];
        $originalName = (string) $file['name'];
        $sizeBytes = (int) $file['size'];
        $mimeType = SubjectFile::normalizeMime(
            isset($file['type']) ? (string) $file['type'] : '',
            $originalName
        );

        if ($temporaryPath === '' || $originalName === '') {
            throw new InvalidArgumentException('A file is required.');
        }

        if ($sizeBytes <= 0 || $sizeBytes > SubjectFile::maxSizeForMime($mimeType)) {
            throw new InvalidArgumentException(SubjectFile::sizeErrorMessage($mimeType));
        }

        return [
            'temporaryPath' => $temporaryPath,
            'originalName' => $originalName,
            'mimeType' => $mimeType,
            'sizeBytes' => $sizeBytes,
        ];
    }
}
