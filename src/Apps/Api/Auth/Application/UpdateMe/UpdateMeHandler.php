<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Auth\Application\UpdateMe;

use Gaby\Apps\Api\Career\Domain\Exception\SubjectYearGroupNotFoundException;
use Gaby\Apps\Api\Career\Domain\SubjectYearGroupRepositoryInterface;
use Gaby\Apps\Api\User\Domain\Exception\UserNotFoundException;
use Gaby\Apps\Api\User\Domain\User;
use Gaby\Apps\Api\User\Domain\UserRepositoryInterface;

final class UpdateMeHandler
{
    /** @var UserRepositoryInterface */
    private $users;

    /** @var SubjectYearGroupRepositoryInterface */
    private $groups;

    public function __construct(
        UserRepositoryInterface $users,
        SubjectYearGroupRepositoryInterface $groups
    ) {
        $this->users = $users;
        $this->groups = $groups;
    }

    public function handle(UpdateMeCommand $command): User
    {
        $user = $this->users->findById($command->userId);

        if ($user === null) {
            throw UserNotFoundException::withId($command->userId);
        }

        if ($command->defaultYearGroupId !== null) {
            $group = $this->groups->findById($command->defaultYearGroupId);

            if ($group === null) {
                throw SubjectYearGroupNotFoundException::withId($command->defaultYearGroupId);
            }
        }

        $user->setDefaultYearGroup($command->defaultYearGroupId);
        $this->users->save($user);

        return $user;
    }
}
