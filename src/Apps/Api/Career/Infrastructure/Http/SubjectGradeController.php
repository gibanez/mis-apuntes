<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Infrastructure\Http;

use Gaby\Apps\Api\Career\Application\CreateSubjectGrade\CreateSubjectGradeCommand;
use Gaby\Apps\Api\Career\Application\CreateSubjectGrade\CreateSubjectGradeHandler;
use Gaby\Apps\Api\Career\Application\DeleteSubjectGrade\DeleteSubjectGradeCommand;
use Gaby\Apps\Api\Career\Application\DeleteSubjectGrade\DeleteSubjectGradeHandler;
use Gaby\Apps\Api\Career\Application\ListSubjectGrades\ListSubjectGradesHandler;
use Gaby\Apps\Api\Career\Application\ListSubjectGrades\ListSubjectGradesQuery;
use Gaby\Apps\Api\Career\Application\UpdateSubjectGrade\UpdateSubjectGradeCommand;
use Gaby\Apps\Api\Career\Application\UpdateSubjectGrade\UpdateSubjectGradeHandler;
use Gaby\Apps\Api\Career\Application\Ownership\OwnershipResolver;
use Gaby\Apps\Api\Career\Domain\Exception\SubjectFileNotFoundException;
use Gaby\Apps\Api\Career\Domain\Exception\SubjectGradeNotFoundException;
use Gaby\Apps\Api\Career\Domain\Exception\SubjectNotFoundException;
use Gaby\Apps\Api\Career\Domain\SubjectGrade;
use Gaby\Shared\Http\JsonResponseTrait;
use Gaby\Shared\Http\RequestInputTrait;
use InvalidArgumentException;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class SubjectGradeController
{
    use JsonResponseTrait;
    use RequestInputTrait;

    /** @var CreateSubjectGradeHandler */
    private $create;

    /** @var ListSubjectGradesHandler */
    private $list;

    /** @var UpdateSubjectGradeHandler */
    private $update;

    /** @var DeleteSubjectGradeHandler */
    private $delete;

    /** @var OwnershipResolver */
    private $ownership;

    public function __construct(
        CreateSubjectGradeHandler $create,
        ListSubjectGradesHandler $list,
        UpdateSubjectGradeHandler $update,
        DeleteSubjectGradeHandler $delete,
        OwnershipResolver $ownership
    ) {
        $this->create = $create;
        $this->list = $list;
        $this->update = $update;
        $this->delete = $delete;
        $this->ownership = $ownership;
    }

    public function list(Request $request, Response $response, array $args): Response
    {
        try {
            $grades = $this->list->handle(new ListSubjectGradesQuery($this->resolveSubjectId($this->userId($request), (string) $args['subjectId'])));
        } catch (SubjectNotFoundException $error) {
            return $this->json($response, ['error' => $error->getMessage()], 404);
        }

        return $this->json($response, [
            'grades' => array_map(function (SubjectGrade $grade): array {
                return $grade->toArray();
            }, $grades),
        ]);
    }

    public function create(Request $request, Response $response, array $args): Response
    {
        try {
            $data = $this->body($request);
            $grade = $this->create->handle(new CreateSubjectGradeCommand(
                $this->resolveSubjectId($this->userId($request), (string) $args['subjectId']),
                $this->requireString($data, 'grade'),
                $this->requireString($data, 'gradedAt'),
                $this->optionalString($data, 'description'),
                $this->fileIds($data)
            ));
        } catch (InvalidArgumentException $error) {
            return $this->json($response, ['error' => $error->getMessage()], 422);
        } catch (SubjectNotFoundException | SubjectFileNotFoundException $error) {
            return $this->json($response, ['error' => $error->getMessage()], 404);
        }

        return $this->json($response, ['grade' => $grade->toArray()], 201);
    }

    public function update(Request $request, Response $response, array $args): Response
    {
        try {
            $data = $this->body($request);
            $grade = $this->update->handle(new UpdateSubjectGradeCommand(
                $this->resolveSubjectId($this->userId($request), (string) $args['subjectId']),
                (string) $args['gradeId'],
                $this->requireString($data, 'grade'),
                $this->requireString($data, 'gradedAt'),
                $this->optionalString($data, 'description'),
                $this->fileIds($data)
            ));
        } catch (InvalidArgumentException $error) {
            return $this->json($response, ['error' => $error->getMessage()], 422);
        } catch (
            SubjectNotFoundException
            | SubjectGradeNotFoundException
            | SubjectFileNotFoundException $error
        ) {
            return $this->json($response, ['error' => $error->getMessage()], 404);
        }

        return $this->json($response, ['grade' => $grade->toArray()]);
    }

    public function delete(Request $request, Response $response, array $args): Response
    {
        try {
            $this->delete->handle(new DeleteSubjectGradeCommand(
                $this->resolveSubjectId($this->userId($request), (string) $args['subjectId']),
                (string) $args['gradeId']
            ));
        } catch (SubjectNotFoundException | SubjectGradeNotFoundException $error) {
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
    private function fileIds(array $data): array
    {
        if (!array_key_exists('fileIds', $data) || $data['fileIds'] === null) {
            return [];
        }

        if (!is_array($data['fileIds'])) {
            throw new InvalidArgumentException('File ids must be an array.');
        }

        return $data['fileIds'];
    }
}
