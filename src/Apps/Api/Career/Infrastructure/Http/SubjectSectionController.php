<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Infrastructure\Http;

use Gaby\Apps\Api\Career\Application\CreateSubjectSection\CreateSubjectSectionCommand;
use Gaby\Apps\Api\Career\Application\CreateSubjectSection\CreateSubjectSectionHandler;
use Gaby\Apps\Api\Career\Application\DeleteSubjectSection\DeleteSubjectSectionCommand;
use Gaby\Apps\Api\Career\Application\DeleteSubjectSection\DeleteSubjectSectionHandler;
use Gaby\Apps\Api\Career\Application\ListSubjectSections\ListSubjectSectionsHandler;
use Gaby\Apps\Api\Career\Application\ListSubjectSections\ListSubjectSectionsQuery;
use Gaby\Apps\Api\Career\Application\UpdateSubjectSection\UpdateSubjectSectionCommand;
use Gaby\Apps\Api\Career\Application\UpdateSubjectSection\UpdateSubjectSectionHandler;
use Gaby\Apps\Api\Career\Application\Ownership\OwnershipResolver;
use Gaby\Apps\Api\Career\Domain\Exception\SubjectFileNotFoundException;
use Gaby\Apps\Api\Career\Domain\Exception\SubjectNotFoundException;
use Gaby\Apps\Api\Career\Domain\Exception\SubjectSectionNotFoundException;
use Gaby\Apps\Api\Career\Domain\SubjectSection;
use Gaby\Apps\Api\Career\Domain\SubjectSectionRepositoryInterface;
use Gaby\Shared\Http\JsonResponseTrait;
use Gaby\Shared\Http\RequestInputTrait;
use InvalidArgumentException;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class SubjectSectionController
{
    use JsonResponseTrait;
    use RequestInputTrait;

    /** @var CreateSubjectSectionHandler */
    private $create;

    /** @var ListSubjectSectionsHandler */
    private $list;

    /** @var UpdateSubjectSectionHandler */
    private $update;

    /** @var DeleteSubjectSectionHandler */
    private $delete;

    /** @var SubjectSectionRepositoryInterface */
    private $sections;

    /** @var OwnershipResolver */
    private $ownership;

    public function __construct(
        CreateSubjectSectionHandler $create,
        ListSubjectSectionsHandler $list,
        UpdateSubjectSectionHandler $update,
        DeleteSubjectSectionHandler $delete,
        SubjectSectionRepositoryInterface $sections,
        OwnershipResolver $ownership
    ) {
        $this->create = $create;
        $this->list = $list;
        $this->update = $update;
        $this->delete = $delete;
        $this->sections = $sections;
        $this->ownership = $ownership;
    }

    public function list(Request $request, Response $response, array $args): Response
    {
        try {
            $sections = $this->list->handle(new ListSubjectSectionsQuery($this->resolveSubjectId($this->userId($request), (string) $args['subjectId'])));
        } catch (SubjectNotFoundException $error) {
            return $this->json($response, ['error' => $error->getMessage()], 404);
        }

        return $this->json($response, [
            'sections' => array_map(function (SubjectSection $section): array {
                return $section->toArray();
            }, $sections),
        ]);
    }

    public function create(Request $request, Response $response, array $args): Response
    {
        try {
            $data = $this->body($request);
            $section = $this->create->handle(new CreateSubjectSectionCommand(
                $this->resolveSubjectId($this->userId($request), (string) $args['subjectId']),
                $this->requireString($data, 'title'),
                $this->readFileIds($data),
                $this->readNotes($data)
            ));
        } catch (InvalidArgumentException $error) {
            return $this->json($response, ['error' => $error->getMessage()], 422);
        } catch (SubjectNotFoundException | SubjectFileNotFoundException $error) {
            return $this->json($response, ['error' => $error->getMessage()], 404);
        }

        return $this->json($response, ['section' => $section->toArray()], 201);
    }

    public function update(Request $request, Response $response, array $args): Response
    {
        try {
            $data = $this->body($request);
            $subjectId = $this->resolveSubjectId($this->userId($request), (string) $args['subjectId']);
            $section = $this->update->handle(new UpdateSubjectSectionCommand(
                $subjectId,
                $this->resolveSectionId($this->userId($request), $subjectId, (string) $args['sectionId']),
                $this->requireString($data, 'title'),
                $this->readFileIds($data),
                $this->readNotes($data)
            ));
        } catch (InvalidArgumentException $error) {
            return $this->json($response, ['error' => $error->getMessage()], 422);
        } catch (
            SubjectNotFoundException
            | SubjectFileNotFoundException
            | SubjectSectionNotFoundException $error
        ) {
            return $this->json($response, ['error' => $error->getMessage()], 404);
        }

        return $this->json($response, ['section' => $section->toArray()]);
    }

    public function delete(Request $request, Response $response, array $args): Response
    {
        try {
            $subjectId = $this->resolveSubjectId($this->userId($request), (string) $args['subjectId']);
            $this->delete->handle(new DeleteSubjectSectionCommand(
                $subjectId,
                $this->resolveSectionId($this->userId($request), $subjectId, (string) $args['sectionId'])
            ));
        } catch (SubjectNotFoundException | SubjectSectionNotFoundException $error) {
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
    private function body(Request $request): array
    {
        $body = $request->getParsedBody();

        return is_array($body) ? $body : [];
    }

    /**
     * @param array<string, mixed> $data
     * @return string[]
     */
    private function readFileIds(array $data): array
    {
        $value = $data['fileIds'] ?? [];

        if ($value === null) {
            return [];
        }

        if (!is_array($value)) {
            throw new InvalidArgumentException('File ids must be an array.');
        }

        return array_map(function ($fileId): string {
            if (is_array($fileId) || is_object($fileId)) {
                throw new InvalidArgumentException('File ids must be strings.');
            }

            return (string) $fileId;
        }, $value);
    }

    /**
     * @param array<string, mixed> $data
     * @return array<int, array<string, mixed>>
     */
    private function readNotes(array $data): array
    {
        $value = $data['notes'] ?? [];

        if ($value === null) {
            return [];
        }

        if (!is_array($value)) {
            throw new InvalidArgumentException('Notes must be an array.');
        }

        return array_map(function ($note): array {
            if (!is_array($note)) {
                throw new InvalidArgumentException('Each note must be an object.');
            }

            return [
                'id' => isset($note['id']) ? (string) $note['id'] : null,
                'title' => $this->optionalString($note, 'title'),
                'content' => isset($note['content']) ? (string) $note['content'] : '',
                'source' => $this->optionalString($note, 'source'),
            ];
        }, $value);
    }
}
