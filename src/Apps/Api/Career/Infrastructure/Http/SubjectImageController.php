<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Infrastructure\Http;

use Gaby\Apps\Api\Career\Application\DeleteSubjectImage\DeleteSubjectImageCommand;
use Gaby\Apps\Api\Career\Application\DeleteSubjectImage\DeleteSubjectImageHandler;
use Gaby\Apps\Api\Career\Application\UploadSubjectImage\UploadSubjectImageCommand;
use Gaby\Apps\Api\Career\Application\Ownership\OwnershipResolver;
use Gaby\Apps\Api\Career\Application\UploadSubjectImage\UploadSubjectImageHandler;
use Gaby\Apps\Api\Career\Domain\Exception\SubjectNotFoundException;
use Gaby\Apps\Api\Career\Domain\Subject;
use Gaby\Apps\Api\Career\Domain\SubjectFile;
use Gaby\Apps\Api\Career\Domain\SubjectFileStorageInterface;
use Gaby\Shared\Http\JsonResponseTrait;
use InvalidArgumentException;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use RuntimeException;

final class SubjectImageController
{
    use JsonResponseTrait;

    /** @var UploadSubjectImageHandler */
    private $upload;

    /** @var DeleteSubjectImageHandler */
    private $deleteImage;

    /** @var OwnershipResolver */
    private $ownership;

    /** @var SubjectFileStorageInterface */
    private $storage;

    public function __construct(
        UploadSubjectImageHandler $upload,
        DeleteSubjectImageHandler $deleteImage,
        OwnershipResolver $ownership,
        SubjectFileStorageInterface $storage
    ) {
        $this->upload = $upload;
        $this->deleteImage = $deleteImage;
        $this->ownership = $ownership;
        $this->storage = $storage;
    }

    public function show(Request $request, Response $response, array $args): Response
    {
        try {
            $subject = $this->resolveSubject($this->userId($request), (string) $args['subjectId']);
        } catch (SubjectNotFoundException $error) {
            return $this->json($response, ['error' => $error->getMessage()], 404);
        }

        if ($subject->imagePath() === null) {
            return $this->json($response, ['error' => 'Subject image not found.'], 404);
        }

        $absolutePath = $this->storage->absolutePath($subject->imagePath());

        if (!is_file($absolutePath)) {
            return $this->json($response, ['error' => 'Subject image not found.'], 404);
        }

        $contents = file_get_contents($absolutePath);

        if ($contents === false) {
            return $this->json($response, ['error' => 'The image could not be read.'], 500);
        }

        $response->getBody()->write($contents);

        return $response
            ->withHeader('Content-Type', $this->mimeForPath($subject->imagePath()))
            ->withHeader('Cache-Control', 'private, no-store');
    }

    public function upload(Request $request, Response $response, array $args): Response
    {
        try {
            $image = $this->readUploadedImage();
            $subject = $this->upload->handle(new UploadSubjectImageCommand(
                $this->resolveSubjectId($this->userId($request), (string) $args['subjectId']),
                $image['temporaryPath'],
                $image['originalName'],
                $image['mimeType'],
                $image['sizeBytes']
            ));
        } catch (InvalidArgumentException $error) {
            return $this->json($response, ['error' => $error->getMessage()], 422);
        } catch (SubjectNotFoundException $error) {
            return $this->json($response, ['error' => $error->getMessage()], 404);
        } catch (RuntimeException $error) {
            return $this->json($response, ['error' => 'The image could not be stored.'], 500);
        }

        return $this->json($response, ['subject' => $subject->toArray()], 201);
    }

    public function delete(Request $request, Response $response, array $args): Response
    {
        try {
            $subject = $this->deleteImage->handle(new DeleteSubjectImageCommand(
                $this->resolveSubjectId($this->userId($request), (string) $args['subjectId'])
            ));
        } catch (SubjectNotFoundException $error) {
            return $this->json($response, ['error' => $error->getMessage()], 404);
        }

        return $this->json($response, ['subject' => $subject->toArray()]);
    }

    private function userId(Request $request): string
    {
        return (string) $request->getAttribute('userId');
    }

    private function resolveSubjectId(string $userId, string $idOrSlug): string
    {
        return $this->resolveSubject($userId, $idOrSlug)->id();
    }

    private function resolveSubject(string $userId, string $idOrSlug): Subject
    {
        return $this->ownership->subject($userId, $idOrSlug);
    }

    private function mimeForPath(string $path): string
    {
        $extension = strtolower((string) pathinfo($path, PATHINFO_EXTENSION));

        $map = [
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'webp' => 'image/webp',
            'gif' => 'image/gif',
        ];

        return isset($map[$extension]) ? $map[$extension] : 'application/octet-stream';
    }

    /**
     * @return array<string, mixed>
     */
    private function readUploadedImage(): array
    {
        $file = isset($_FILES['image']) ? $_FILES['image'] : null;

        if (!is_array($file) || !isset($file['error'], $file['tmp_name'], $file['name'], $file['size'])) {
            throw new InvalidArgumentException('An image is required.');
        }

        if (is_array($file['error']) || (int) $file['error'] !== UPLOAD_ERR_OK) {
            throw new InvalidArgumentException('The image could not be uploaded.');
        }

        $temporaryPath = (string) $file['tmp_name'];
        $originalName = (string) $file['name'];
        $sizeBytes = (int) $file['size'];
        $mimeType = isset($file['type']) ? (string) $file['type'] : '';

        if ($temporaryPath === '' || $originalName === '') {
            throw new InvalidArgumentException('An image is required.');
        }

        if ($sizeBytes <= 0 || $sizeBytes > SubjectFile::MAX_SIZE_BYTES) {
            throw new InvalidArgumentException(sprintf(
                'File size must be between 1 byte and %d MB.',
                (int) (SubjectFile::MAX_SIZE_BYTES / (1024 * 1024))
            ));
        }

        return [
            'temporaryPath' => $temporaryPath,
            'originalName' => $originalName,
            'mimeType' => $mimeType,
            'sizeBytes' => $sizeBytes,
        ];
    }
}
