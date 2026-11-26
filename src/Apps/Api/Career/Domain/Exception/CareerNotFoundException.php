<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Domain\Exception;

use RuntimeException;

final class CareerNotFoundException extends RuntimeException
{
    public static function withId(string $id): self
    {
        return new self('Career not found: ' . $id);
    }
}
