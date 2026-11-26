<?php

declare(strict_types=1);

namespace Gaby\Shared\Http;

use InvalidArgumentException;

/**
 * Centralizes parsing of controller input. Controllers map
 * InvalidArgumentException to a 422 response.
 */
trait RequestInputTrait
{
    /**
     * @param array<string, mixed> $data
     */
    protected function requireString(array $data, string $key): string
    {
        if (!array_key_exists($key, $data)) {
            throw new InvalidArgumentException(ucfirst($key) . ' is required.');
        }

        $value = $data[$key];

        if (is_array($value) || is_object($value)) {
            throw new InvalidArgumentException(ucfirst($key) . ' must be a string.');
        }

        $value = trim((string) $value);

        if ($value === '') {
            throw new InvalidArgumentException(ucfirst($key) . ' is required.');
        }

        return $value;
    }

    /**
     * @param array<string, mixed> $data
     */
    protected function optionalString(array $data, string $key): ?string
    {
        if (!array_key_exists($key, $data) || $data[$key] === null) {
            return null;
        }

        $value = $data[$key];

        if (is_array($value) || is_object($value)) {
            throw new InvalidArgumentException(ucfirst($key) . ' must be a string.');
        }

        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    /**
     * @param array<string, mixed> $data
     */
    protected function optionalInt(array $data, string $key, ?int $min = null): ?int
    {
        if (!array_key_exists($key, $data) || $data[$key] === null || $data[$key] === '') {
            return null;
        }

        $value = $data[$key];

        if (is_array($value) || is_object($value) || is_bool($value)) {
            throw new InvalidArgumentException(ucfirst($key) . ' must be an integer.');
        }

        $integer = filter_var($value, FILTER_VALIDATE_INT);

        if ($integer === false) {
            throw new InvalidArgumentException(ucfirst($key) . ' must be an integer.');
        }

        if ($min !== null && $integer < $min) {
            throw new InvalidArgumentException(ucfirst($key) . ' must be at least ' . $min . '.');
        }

        return $integer;
    }

    /**
     * @param array<string, mixed> $data
     */
    protected function optionalBool(array $data, string $key): ?bool
    {
        if (!array_key_exists($key, $data) || $data[$key] === null || $data[$key] === '') {
            return null;
        }

        $value = $data[$key];

        if (is_bool($value)) {
            return $value;
        }

        if (in_array($value, [1, '1', 'true', true], true)) {
            return true;
        }

        if (in_array($value, [0, '0', 'false', false], true)) {
            return false;
        }

        throw new InvalidArgumentException(ucfirst($key) . ' must be a boolean.');
    }
}
