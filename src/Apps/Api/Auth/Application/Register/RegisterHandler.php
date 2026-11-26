<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Auth\Application\Register;

use Gaby\Apps\Api\Auth\Domain\TokenGeneratorInterface;
use Gaby\Apps\Api\User\Domain\Exception\EmailAlreadyInUseException;
use Gaby\Apps\Api\User\Domain\User;
use Gaby\Apps\Api\User\Domain\UserRepositoryInterface;

final class RegisterHandler
{
    /** @var UserRepositoryInterface */
    private $users;

    /** @var TokenGeneratorInterface */
    private $tokens;

    public function __construct(UserRepositoryInterface $users, TokenGeneratorInterface $tokens)
    {
        $this->users = $users;
        $this->tokens = $tokens;
    }

    public function handle(RegisterCommand $command): RegisterResult
    {
        if ($this->users->existsByEmail($command->email)) {
            throw EmailAlreadyInUseException::withEmail($command->email);
        }

        $user = User::create($command->name, $command->email, $command->password);
        $this->users->save($user);

        $token = $this->tokens->generate($user->id(), $user->email());

        return new RegisterResult($token, [
            'id' => $user->id(),
            'name' => $user->name(),
            'email' => $user->email(),
            'provider' => $user->provider(),
        ]);
    }
}
