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
use Gaby\Apps\Api\Career\Application\UploadSubjectFile\UploadSubjectFileCommand;
use Gaby\Apps\Api\Career\Application\UploadSubjectFile\UploadSubjectFileHandler;
use Gaby\Apps\Api\Career\Application\Ownership\OwnershipResolver;
use Gaby\Apps\Api\Career\Domain\Exception\OcrExtractionException;
use Gaby\Apps\Api\Career\Domain\Exception\SubjectFileNotFoundException;
use Gaby\Apps\Api\Career\Domain\Exception\SubjectNotFoundException;
use Gaby\Apps\Api\Career\Domain\Exception\SubjectSectionNotFoundException;
use Gaby\Apps\Api\Career\Domain\SubjectFile;
use Gaby\Apps\Api\Career\Domain\SubjectFileStorageInterface;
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
        OwnershipResolver $ownership,
        SubjectFileStorageInterface $storage
    ) {
        $this->upload = $upload;
        $this->listFiles = $listFiles;
        $this->deleteFile = $deleteFile;
        $this->extractOcr = $extractOcr;
        $this->enqueueMarkdown = $enqueueMarkdown;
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

        $contents = file_get_contents($absolutePath);

        if ($contents === false) {
            return $this->json($response, ['error' => 'The file could not be read.'], 500);
        }

        $response->getBody()->write($contents);

        return $response
            ->withHeader('Content-Type', $file->mimeType())
            ->withHeader('Content-Disposition', "inline; filename*=UTF-8''" . rawurlencode($file->originalName()))
            ->withHeader('Cache-Control', 'private, no-store');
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
        }

        return $this->json($response, ['queued' => true], 202);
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
        $mimeType = isset($file['type']) ? (string) $file['type'] : '';

        if ($temporaryPath === '' || $originalName === '') {
            throw new InvalidArgumentException('A file is required.');
        }

        if ($sizeBytes <= 0 || $sizeBytes > SubjectFile::MAX_SIZE_BYTES) {
            throw new InvalidArgumentException('File size must be between 1 byte and 10 MB.');
        }

        return [
            'temporaryPath' => $temporaryPath,
            'originalName' => $originalName,
            'mimeType' => $mimeType,
            'sizeBytes' => $sizeBytes,
        ];
    }
}
