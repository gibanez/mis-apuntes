<?php

declare(strict_types=1);

use Gaby\Apps\Api\Career\Domain\Subject;

test('una materia sin icono no expone ninguno', function (): void {
    $subject = Subject::create('career-1', 'Matematica I');

    expect($subject->icon())->toBeNull();
    expect($subject->toArray()['icon'])->toBeNull();
    expect($subject->toArray()['imageUrl'])->toBeNull();
});

test('guarda el emoji como texto libre', function (): void {
    $subject = Subject::create(
        'career-1',
        'Matematica I',
        null,
        null,
        null,
        null,
        Subject::STATUS_ACTIVE,
        null,
        null,
        [],
        Subject::KIND_REGULAR,
        null,
        null,
        null,
        null,
        '🧠'
    );

    expect($subject->icon())->toBe('🧠');
    expect($subject->toArray()['icon'])->toBe('🧠');
});

test('rechaza iconos con mas de 32 caracteres', function (): void {
    expect(fn () => Subject::normalizeIcon(str_repeat('📘', 33)))
        ->toThrow(InvalidArgumentException::class);
});

test('editar sin icono lo conserva y con cadena vacia lo quita', function (): void {
    $subject = Subject::create(
        'career-1',
        'Matematica I',
        null,
        null,
        null,
        null,
        Subject::STATUS_ACTIVE,
        null,
        null,
        [],
        Subject::KIND_REGULAR,
        null,
        null,
        null,
        null,
        '🧠'
    );

    $subject->updateDetails('Matematica I', null, null, null, null, Subject::STATUS_ACTIVE);
    expect($subject->icon())->toBe('🧠');

    $subject->updateDetails(
        'Matematica I',
        null,
        null,
        null,
        null,
        Subject::STATUS_ACTIVE,
        null,
        null,
        [],
        Subject::KIND_REGULAR,
        null,
        null,
        null,
        '',
        true
    );
    expect($subject->icon())->toBeNull();
});
