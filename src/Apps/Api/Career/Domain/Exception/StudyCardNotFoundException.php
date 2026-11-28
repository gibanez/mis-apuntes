<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Domain\Exception;

use RuntimeException;

final class StudyCardNotFoundException extends RuntimeException
{
    public static function withId(string $id): self
    {
        return new self('Study card not found: ' . $id . '.');
    }

    public static function withIdForSubject(string $id, string $subjectId): self
    {
        return new self('Study card not found for subject ' . $subjectId . ': ' . $id . '.');
    }
}
