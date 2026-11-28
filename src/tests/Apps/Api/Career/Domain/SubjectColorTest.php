<?php

declare(strict_types=1);

use Gaby\Apps\Api\Career\Domain\Subject;

test('una materia sin color usa el color por defecto', function (): void {
    $subject = Subject::create('career-1', 'Matematica I');

    expect($subject->color())->toBe(Subject::DEFAULT_COLOR);
    expect($subject->toArray()['color'])->toBe(Subject::DEFAULT_COLOR);
});

test('normaliza el color hexadecimal a minusculas', function (): void {
    $short = Subject::create('career-1', 'Matematica I', null, null, null, null, Subject::STATUS_ACTIVE, null, null, [], Subject::KIND_REGULAR, '#ABC');
    $long = Subject::create('career-1', 'Matematica II', null, null, null, null, Subject::STATUS_ACTIVE, null, null, [], Subject::KIND_REGULAR, '#FF8800');

    expect($short->color())->toBe('#abc');
    expect($long->color())->toBe('#ff8800');
});

test('rechaza colores que no son hexadecimales', function (): void {
    expect(fn () => Subject::create('career-1', 'Matematica I', null, null, null, null, Subject::STATUS_ACTIVE, null, null, [], Subject::KIND_REGULAR, 'rojo'))
        ->toThrow(\InvalidArgumentException::class);
});

test('editar sin color conserva el actual y con color lo reemplaza', function (): void {
    $subject = Subject::create('career-1', 'Matematica I', null, null, null, null, Subject::STATUS_ACTIVE, null, null, [], Subject::KIND_REGULAR, '#123456');

    $subject->updateDetails('Matematica I', null, null, null, null, Subject::STATUS_ACTIVE, null, null, [], Subject::KIND_REGULAR, null);
    expect($subject->color())->toBe('#123456');

    $subject->updateDetails('Matematica I', null, null, null, null, Subject::STATUS_ACTIVE, null, null, [], Subject::KIND_REGULAR, '#abcdef');
    expect($subject->color())->toBe('#abcdef');
});
