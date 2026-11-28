<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Domain;

use InvalidArgumentException;

/**
 * Canonical email address for a subject's teacher.
 * Built in the controller so every stored address has one shape.
 */
final class Email
{
    /** @var string */
    private $value;

    private function __construct(string $value)
    {
        $this->value = $value;
    }

    public static function fromInput(string $input): self
    {
        $value = strtolower(trim($input));

        if ($value === '') {
            throw new InvalidArgumentException('Email is required.');
        }

        if (strlen($value) > 190 || filter_var($value, FILTER_VALIDATE_EMAIL) === false) {
            throw new InvalidArgumentException('Invalid email address.');
        }

        return new self($value);
    }

    public function value(): string
    {
        return $this->value;
    }
}
