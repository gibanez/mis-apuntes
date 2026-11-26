<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Domain;

use InvalidArgumentException;

/**
 * Canonical phone number: keeps an optional leading "+" and digits only.
 * Built in the controller so every stored/searchable phone has one shape.
 */
final class Phone
{
    /** @var string */
    private $value;

    private function __construct(string $value)
    {
        $this->value = $value;
    }

    public static function fromInput(string $input): self
    {
        $input = trim($input);

        if ($input === '') {
            throw new InvalidArgumentException('Phone is required.');
        }

        $plus = strpos($input, '+') === 0 || strpos($input, '00') === 0;
        $digits = preg_replace('/\D+/', '', $input) ?? '';

        if (strpos($input, '00') === 0) {
            $digits = substr($digits, 2);
        }

        if (strlen($digits) < 8 || strlen($digits) > 15) {
            throw new InvalidArgumentException('Phone must have between 8 and 15 digits.');
        }

        return new self(($plus ? '+' : '') . $digits);
    }

    public function value(): string
    {
        return $this->value;
    }
}
