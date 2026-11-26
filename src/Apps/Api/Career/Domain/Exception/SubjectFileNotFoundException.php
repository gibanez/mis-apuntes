<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Domain\Exception;

use RuntimeException;

final class SubjectFileNotFoundException extends RuntimeException
{
    public static function withId(string $id): self
    {
        return new self('Subject file not found: ' . $id . '.');
    }
}
