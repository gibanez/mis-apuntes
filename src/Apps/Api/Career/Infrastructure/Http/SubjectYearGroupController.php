<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Infrastructure\Http;

use Gaby\Apps\Api\Career\Application\CreateSubjectYearGroup\CreateSubjectYearGroupCommand;
use Gaby\Apps\Api\Career\Application\CreateSubjectYearGroup\CreateSubjectYearGroupHandler;
use Gaby\Apps\Api\Career\Application\DeleteSubjectYearGroup\DeleteSubjectYearGroupCommand;
use Gaby\Apps\Api\Career\Application\DeleteSubjectYearGroup\DeleteSubjectYearGroupHandler;
use Gaby\Apps\Api\Career\Application\ListSubjectYearGroups\ListSubjectYearGroupsHandler;
use Gaby\Apps\Api\Career\Application\ListSubjectYearGroups\ListSubjectYearGroupsQuery;
use Gaby\Apps\Api\Career\Application\UpdateSubjectYearGroup\UpdateSubjectYearGroupCommand;
use Gaby\Apps\Api\Career\Application\UpdateSubjectYearGroup\UpdateSubjectYearGroupHandler;
use Gaby\Apps\Api\Career\Application\Ownership\OwnershipResolver;
use Gaby\Apps\Api\Career\Domain\CareerRepositoryInterface;
use Gaby\Apps\Api\Career\Domain\Exception\CareerNotFoundException;
use Gaby\Apps\Api\Career\Domain\Exception\SubjectYearGroupNotFoundException;
use Gaby\Apps\Api\Career\Domain\SubjectYearGroup;
use Gaby\Apps\Api\Career\Domain\SubjectYearGroupRepositoryInterface;
use Gaby\Shared\Http\JsonResponseTrait;
use Gaby\Shared\Http\RequestInputTrait;
use InvalidArgumentException;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class SubjectYearGroupController
{
    use JsonResponseTrait;
    use RequestInputTrait;

    /** @var CreateSubjectYearGroupHandler */
    private $createGroup;

    /** @var ListSubjectYearGroupsHandler */
    private $listGroups;

    /** @var UpdateSubjectYearGroupHandler */
    private $updateGroup;

    /** @var DeleteSubjectYearGroupHandler */
    private $deleteGroup;

    /** @var CareerRepositoryInterface */
    private $careers;

    /** @var SubjectYearGroupRepositoryInterface */
    private $groups;

    /** @var OwnershipResolver */
    private $ownership;

    public function __construct(
        CreateSubjectYearGroupHandler $createGroup,
        ListSubjectYearGroupsHandler $listGroups,
        UpdateSubjectYearGroupHandler $updateGroup,
        DeleteSubjectYearGroupHandler $deleteGroup,
        CareerRepositoryInterface $careers,
        SubjectYearGroupRepositoryInterface $groups,
        OwnershipResolver $ownership
    ) {
        $this->createGroup = $createGroup;
        $this->listGroups = $listGroups;
        $this->updateGroup = $updateGroup;
        $this->deleteGroup = $deleteGroup;
        $this->careers = $careers;
        $this->groups = $groups;
        $this->ownership = $ownership;
    }

    public function list(Request $request, Response $response, array $args): Response
    {
        try {
            $groups = $this->listGroups->handle(new ListSubjectYearGroupsQuery(
                $this->resolveCareerId($this->userId($request), (string) $args['careerId'])
            ));
        } catch (CareerNotFoundException $error) {
            return $this->json($response, ['error' => $error->getMessage()], 404);
        }

        return $this->json($response, [
            'groups' => array_map(function (SubjectYearGroup $group): array {
                return $group->toArray();
            }, $groups),
        ]);
    }

    public function create(Request $request, Response $response, array $args): Response
    {
        $data = (array) $request->getParsedBody();

        try {
            $group = $this->createGroup->handle(new CreateSubjectYearGroupCommand(
                $this->resolveCareerId($this->userId($request), (string) $args['careerId']),
                $this->requireString($data, 'name')
            ));
        } catch (InvalidArgumentException $error) {
            return $this->json($response, ['error' => $error->getMessage()], 422);
        } catch (CareerNotFoundException $error) {
            return $this->json($response, ['error' => $error->getMessage()], 404);
        }

        return $this->json($response, $group->toArray(), 201);
    }

    public function update(Request $request, Response $response, array $args): Response
    {
        $data = (array) $request->getParsedBody();

        try {
            $careerId = $this->resolveCareerId($this->userId($request), (string) $args['careerId']);
            $group = $this->updateGroup->handle(new UpdateSubjectYearGroupCommand(
                $careerId,
                $this->resolveGroupId($this->userId($request), $careerId, (string) $args['groupId']),
                $this->requireString($data, 'name'),
                $this->resolveMoveTarget($data, $careerId)
            ));
        } catch (InvalidArgumentException $error) {
            return $this->json($response, ['error' => $error->getMessage()], 422);
        } catch (CareerNotFoundException | SubjectYearGroupNotFoundException $error) {
            return $this->json($response, ['error' => $error->getMessage()], 404);
        }

        return $this->json($response, $group->toArray());
    }

    public function delete(Request $request, Response $response, array $args): Response
    {
        try {
            $careerId = $this->resolveCareerId($this->userId($request), (string) $args['careerId']);
            $this->deleteGroup->handle(new DeleteSubjectYearGroupCommand(
                $careerId,
                $this->resolveGroupId($this->userId($request), $careerId, (string) $args['groupId'])
            ));
        } catch (CareerNotFoundException | SubjectYearGroupNotFoundException $error) {
            return $this->json($response, ['error' => $error->getMessage()], 404);
        }

        return $response->withStatus(204);
    }

    private function userId(Request $request): string
    {
        return (string) $request->getAttribute('userId');
    }

    private function resolveCareerId(string $userId, string $idOrSlug): string
    {
        return $this->ownership->career($userId, $idOrSlug)->id();
    }

    private function resolveGroupId(string $userId, string $careerId, string $idOrSlug): string
    {
        return $this->ownership->group($userId, $careerId, $idOrSlug)->id();
    }

    /**
     * @param array<string, mixed> $data
     */
    private function resolveMoveTarget(array $data, string $careerId): ?string
    {
        $idOrSlug = $this->optionalString($data, 'moveSubjectsTo');

        if ($idOrSlug === null) {
            return null;
        }

        $group = $this->groups->findByIdOrSlug($idOrSlug);

        if ($group === null || $group->careerId() !== $careerId) {
            throw SubjectYearGroupNotFoundException::withIdForCareer($idOrSlug, $careerId);
        }

        return $group->id();
    }
}
