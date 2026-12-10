<?php

declare(strict_types=1);

use Gaby\Shared\Http\ByteRange;

test('sin cabecera Range no hay rango parcial', function (): void {
    expect(ByteRange::parse('', 1000))->toBeNull();
    expect(ByteRange::parse('items=0-10', 1000))->toBeNull();
});

test('interpreta un rango explicito', function (): void {
    $range = ByteRange::parse('bytes=100-199', 1000);

    expect($range)->toBeInstanceOf(ByteRange::class);
    expect($range->start())->toBe(100);
    expect($range->end())->toBe(199);
    expect($range->length())->toBe(100);
    expect($range->contentRange(1000))->toBe('bytes 100-199/1000');
});

test('un rango abierto llega hasta el final del archivo', function (): void {
    $range = ByteRange::parse('bytes=500-', 1000);

    expect($range->start())->toBe(500);
    expect($range->end())->toBe(999);
    expect($range->length())->toBe(500);
});

test('un rango sufijo toma los ultimos bytes', function (): void {
    $range = ByteRange::parse('bytes=-200', 1000);

    expect($range->start())->toBe(800);
    expect($range->end())->toBe(999);

    $clamped = ByteRange::parse('bytes=-5000', 1000);

    expect($clamped->start())->toBe(0);
    expect($clamped->end())->toBe(999);
});

test('recorta el fin al tamaño del archivo y toma el primer rango', function (): void {
    $range = ByteRange::parse('bytes=900-5000', 1000);

    expect($range->end())->toBe(999);

    $first = ByteRange::parse('bytes=0-9, 20-29', 1000);

    expect($first->start())->toBe(0);
    expect($first->end())->toBe(9);
});

test('rechaza rangos imposibles', function (string $header, int $size): void {
    expect(ByteRange::parse($header, $size))->toBeFalse();
})->with([
    'desde el final' => ['bytes=1000-', 1000],
    'invertido' => ['bytes=200-100', 1000],
    'sufijo cero' => ['bytes=-0', 1000],
    'sin numeros' => ['bytes=a-b', 1000],
    'vacio' => ['bytes=-', 1000],
    'archivo vacio' => ['bytes=0-10', 0],
]);
