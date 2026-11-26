<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Ai\Domain\Exception;

use RuntimeException;

final class AiServiceException extends RuntimeException
{
    public static function withMessage(string $message): self
    {
        return new self($message);
    }

    public static function invalidResponse(): self
    {
        return new self('AI service returned an invalid response.');
    }
}
