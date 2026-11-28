<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Domain\Exception;

use RuntimeException;

final class SubjectYearGroupNotFoundException extends RuntimeException
{
    public static function withId(string $id): self
    {
        return new self('Year group not found: ' . $id);
    }

    public static function withIdForCareer(string $id, string $careerId): self
    {
        return new self('Year group not found in career ' . $careerId . ': ' . $id);
    }
}
