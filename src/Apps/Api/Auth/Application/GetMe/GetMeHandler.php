<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Auth\Application\GetMe;

use Gaby\Apps\Api\User\Domain\Exception\UserNotFoundException;
use Gaby\Apps\Api\User\Domain\User;
use Gaby\Apps\Api\User\Domain\UserRepositoryInterface;

final class GetMeHandler
{
    /** @var UserRepositoryInterface */
    private $users;

    public function __construct(UserRepositoryInterface $users)
    {
        $this->users = $users;
    }

    public function handle(GetMeQuery $query): User
    {
        $user = $this->users->findById($query->userId);

        if ($user === null) {
            throw UserNotFoundException::withId($query->userId);
        }

        return $user;
    }
}
