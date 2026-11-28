<?php

declare(strict_types=1);

use Gaby\Apps\Api\Career\Domain\SubjectYearGroup;

test('un grupo de año genera id y slug y expone los campos del panel', function (): void {
    $group = SubjectYearGroup::create('career-1', '  Anio 1  ', 'anio-1');

    expect($group->id())->toBeString()
        ->and($group->careerId())->toBe('career-1')
        ->and($group->name())->toBe('Anio 1')
        ->and($group->slug())->toBe('anio-1')
        ->and($group->toArray())->toMatchArray([
            'careerId' => 'career-1',
            'name' => 'Anio 1',
            'slug' => 'anio-1',
        ]);
});

test('un grupo de año requiere nombre', function (): void {
    expect(function (): void {
        SubjectYearGroup::create('career-1', '   ', 'anio-1');
    })->toThrow(InvalidArgumentException::class);
});

test('renombrar un grupo no cambia su slug', function (): void {
    $group = SubjectYearGroup::create('career-1', 'Anio 1', 'anio-1');
    $group->rename('Primer año');

    expect($group->name())->toBe('Primer año')
        ->and($group->slug())->toBe('anio-1');
});
