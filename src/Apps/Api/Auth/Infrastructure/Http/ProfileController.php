<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Auth\Infrastructure\Http;

use Gaby\Apps\Api\Auth\Application\GetMe\GetMeHandler;
use Gaby\Apps\Api\Auth\Application\GetMe\GetMeQuery;
use Gaby\Apps\Api\Auth\Application\UpdateMe\UpdateMeCommand;
use Gaby\Apps\Api\Auth\Application\UpdateMe\UpdateMeHandler;
use Gaby\Apps\Api\Career\Application\Ownership\OwnershipResolver;
use Gaby\Apps\Api\Career\Domain\Exception\SubjectYearGroupNotFoundException;
use Gaby\Apps\Api\User\Domain\Exception\UserNotFoundException;
use Gaby\Apps\Api\User\Domain\User;
use Gaby\Shared\Http\JsonResponseTrait;
use Gaby\Shared\Http\RequestInputTrait;
use InvalidArgumentException;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class ProfileController
{
    use JsonResponseTrait;
    use RequestInputTrait;

    /** @var GetMeHandler */
    private $getMe;

    /** @var UpdateMeHandler */
    private $updateMe;

    /** @var OwnershipResolver */
    private $ownership;

    public function __construct(
        GetMeHandler $getMe,
        UpdateMeHandler $updateMe,
        OwnershipResolver $ownership
    ) {
        $this->getMe = $getMe;
        $this->updateMe = $updateMe;
        $this->ownership = $ownership;
    }

    public function show(Request $request, Response $response): Response
    {
        try {
            $user = $this->getMe->handle(new GetMeQuery($this->currentUserId($request)));
        } catch (UserNotFoundException $error) {
            return $this->json($response, ['error' => $error->getMessage()], 404);
        }

        return $this->json($response, $this->serialize($user));
    }

    public function update(Request $request, Response $response): Response
    {
        $data = (array) $request->getParsedBody();

        try {
            $user = $this->updateMe->handle(new UpdateMeCommand(
                $this->currentUserId($request),
                $this->resolveGroupId(
                    $this->currentUserId($request),
                    $this->optionalString($data, 'defaultYearGroupId')
                )
            ));
        } catch (InvalidArgumentException $error) {
            return $this->json($response, ['error' => $error->getMessage()], 422);
        } catch (UserNotFoundException | SubjectYearGroupNotFoundException $error) {
            return $this->json($response, ['error' => $error->getMessage()], 404);
        }

        return $this->json($response, $this->serialize($user));
    }

    private function currentUserId(Request $request): string
    {
        $userId = $request->getAttribute('userId');

        return is_string($userId) ? $userId : '';
    }

    private function resolveGroupId(string $userId, ?string $idOrSlug): ?string
    {
        if ($idOrSlug === null || $idOrSlug === '') {
            return null;
        }

        return $this->ownership->groupForUser($userId, $idOrSlug)->id();
    }

    /**
     * @return array<string, mixed>
     */
    private function serialize(User $user): array
    {
        $group = null;

        if ($user->defaultYearGroupId() !== null) {
            // The FK clears deleted groups in MySQL; also guard stale in-memory
            // preferences and groups that no longer belong to this user.
            try {
                $group = $this->ownership->groupForUser($user->id(), $user->defaultYearGroupId());
            } catch (SubjectYearGroupNotFoundException $error) {
                $group = null;
            }
        }

        $userData = $user->toArray();
        // A deleted group is cleared by the FK in MySQL; this also keeps the
        // payload consistent with in-memory/fallback data.
        $userData['defaultYearGroupId'] = $group === null ? null : $group->id();

        return [
            'user' => $userData,
            'defaultYearGroup' => $group === null ? null : $group->toArray(),
        ];
    }
}
