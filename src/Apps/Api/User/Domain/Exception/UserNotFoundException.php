<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\User\Domain\Exception;

use RuntimeException;

final class UserNotFoundException extends RuntimeException
{
    public static function withId(string $id): self
    {
        return new self('User not found: ' . $id);
    }
}
