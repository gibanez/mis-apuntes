<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Auth\Application\Register;

final class RegisterCommand
{
    /** @var string */
    public $name;

    /** @var string */
    public $email;

    /** @var string */
    public $password;

    public function __construct(string $name, string $email, string $password)
    {
        $this->name = $name;
        $this->email = $email;
        $this->password = $password;
    }
}
