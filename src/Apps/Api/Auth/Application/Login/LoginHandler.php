<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Auth\Application\Login;

use Gaby\Apps\Api\Auth\Domain\Exception\InvalidCredentialsException;
use Gaby\Apps\Api\Auth\Domain\TokenGeneratorInterface;
use Gaby\Apps\Api\User\Domain\UserRepositoryInterface;

final class LoginHandler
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

    public function handle(LoginCommand $command): LoginResult
    {
        $user = $this->users->findByEmail($command->email);

        if ($user === null || !$user->isActive()) {
            throw InvalidCredentialsException::create();
        }

        // Google-only users have no local password, so they cannot log in here.
        $passwordHash = $user->passwordHash();

        if ($passwordHash === null || !password_verify($command->password, $passwordHash)) {
            throw InvalidCredentialsException::create();
        }

        $token = $this->tokens->generate($user->id(), $user->email());

        return new LoginResult($token, [
            'id' => $user->id(),
            'name' => $user->name(),
            'email' => $user->email(),
            'provider' => $user->provider(),
        ]);
    }
}
