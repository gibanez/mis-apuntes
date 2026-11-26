<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Domain\Exception;

use RuntimeException;

final class InvalidScheduleException extends RuntimeException
{
    public static function incomplete(): self
    {
        return new self('Weekday, start time and end time must be provided together.');
    }

    public static function invalidWeekday(string $weekday): self
    {
        return new self('Invalid weekday: ' . $weekday . '.');
    }

    public static function invalidTime(string $field): self
    {
        return new self(ucfirst($field) . ' must be a valid time in HH:MM format.');
    }

    public static function endBeforeStart(): self
    {
        return new self('End time must be after start time.');
    }
}
