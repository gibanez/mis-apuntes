<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Domain\Exception;

use RuntimeException;

final class SubjectSectionNotFoundException extends RuntimeException
{
    public static function withId(string $id): self
    {
        return new self('Subject section not found: ' . $id . '.');
    }

    public static function withIdForSubject(string $id, string $subjectId): self
    {
        return new self('Subject section not found for subject ' . $subjectId . ': ' . $id . '.');
    }
}
