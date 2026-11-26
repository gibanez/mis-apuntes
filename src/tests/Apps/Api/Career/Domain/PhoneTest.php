<?php

declare(strict_types=1);

use Gaby\Apps\Api\Career\Domain\Phone;

test('normaliza un telefono con formato y codigo de pais', function (): void {
    expect(Phone::fromInput('+54 11 1234-5678')->value())->toBe('+541112345678');
    expect(Phone::fromInput('11 1234 5678')->value())->toBe('1112345678');
    expect(Phone::fromInput('0054 11 1234 5678')->value())->toBe('+541112345678');
});

test('rechaza un telefono invalido', function (): void {
    expect(function (): void {
        Phone::fromInput('123');
    })->toThrow(InvalidArgumentException::class);
});
