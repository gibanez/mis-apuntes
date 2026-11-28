<?php

declare(strict_types=1);

use Gaby\Apps\Api\Career\Domain\Email;

test('normaliza el email del docente a minusculas', function (): void {
    expect(Email::fromInput('  Ana.Lopez@Example.COM ')->value())->toBe('ana.lopez@example.com');
});

test('rechaza emails vacios o invalidos', function (): void {
    expect(fn () => Email::fromInput(''))->toThrow(InvalidArgumentException::class, 'Email is required.');
    expect(fn () => Email::fromInput('no-es-un-mail'))->toThrow(InvalidArgumentException::class, 'Invalid email address.');
});
