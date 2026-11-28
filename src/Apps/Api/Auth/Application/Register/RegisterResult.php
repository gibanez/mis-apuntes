<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Auth\Application\Register;

final class RegisterResult
{
    /** @var string */
    public $token;

    /** @var array<string, string|null> */
    public $user;

    /**
     * @param array<string, string|null> $user
     */
    public function __construct(string $token, array $user)
    {
        $this->token = $token;
        $this->user = $user;
    }
}
