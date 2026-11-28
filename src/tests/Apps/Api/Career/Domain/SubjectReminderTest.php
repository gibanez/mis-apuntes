<?php

declare(strict_types=1);

use Gaby\Apps\Api\Career\Domain\SubjectReminder;

test('un recordatorio guarda los cuatro tipos y normaliza el tipo', function (): void {
    foreach (SubjectReminder::TYPES as $type) {
        $reminder = SubjectReminder::create(
            'subject-1',
            strtoupper(' ' . $type . ' '),
            '  Prueba  ',
            '  Detalle  ',
            '2026-12-10',
            '10:30',
            '8'
        );

        expect($reminder->type())->toBe($type)
            ->and($reminder->title())->toBe('Prueba')
            ->and($reminder->description())->toBe('Detalle')
            ->and($reminder->dueDate())->toBe('2026-12-10')
            ->and($reminder->dueTime())->toBe('10:30');
    }
});

test('rechaza un tipo de recordatorio desconocido', function (): void {
    SubjectReminder::create('subject-1', 'fiesta', 'Prueba', null, '2026-12-10', null);
})->throws(InvalidArgumentException::class, 'Invalid reminder type.');

test('valida la fecha y normaliza la hora devuelta por MySQL', function (): void {
    $reminder = SubjectReminder::fromPersistence(
        'id-1',
        'subject-1',
        'exam',
        'Final',
        null,
        '2026-12-10',
        '10:30:00',
        '8,5'
    );

    expect($reminder->dueTime())->toBe('10:30')
        ->and($reminder->grade())->toBe('8,5');

    SubjectReminder::create('subject-1', 'exam', 'Final', null, '2026-02-30', null);
})->throws(InvalidArgumentException::class, 'Due date must be a valid date in YYYY-MM-DD format.');

test('rechaza una hora inválida', function (): void {
    SubjectReminder::create('subject-1', 'exam', 'Final', null, '2026-12-10', '25:00');
})->throws(InvalidArgumentException::class, 'Due time must be a valid time in HH:MM format.');

test('sólo los recordatorios evaluables guardan la nota conseguida', function (): void {
    foreach (SubjectReminder::EVALUABLE_TYPES as $type) {
        $reminder = SubjectReminder::create('subject-1', $type, 'Evaluación', null, '2026-12-10', null, ' 8 ');
        expect($reminder->isEvaluable())->toBeTrue()
            ->and($reminder->grade())->toBe('8');
    }

    $talk = SubjectReminder::create('subject-1', 'talk', 'Charla', null, '2026-12-10', null, '8');
    expect($talk->isEvaluable())->toBeFalse()
        ->and($talk->grade())->toBeNull();
});

test('updateDetails reemplaza todos los datos y limpia la nota de una charla', function (): void {
    $reminder = SubjectReminder::create('subject-1', 'exam', 'Parcial', null, '2026-12-10', null, '7');

    $reminder->updateDetails('talk', 'Charla', null, '2026-12-11', '09:00', '7');

    expect($reminder->type())->toBe('talk')
        ->and($reminder->title())->toBe('Charla')
        ->and($reminder->dueDate())->toBe('2026-12-11')
        ->and($reminder->grade())->toBeNull();
});

test('toArray expone los campos que consume el panel', function (): void {
    $reminder = SubjectReminder::create('subject-1', 'homework', 'TP 1', null, '2026-12-10', null, 'Aprobado');

    expect($reminder->toArray())->toMatchArray([
        'subjectId' => 'subject-1',
        'type' => 'homework',
        'title' => 'TP 1',
        'description' => null,
        'dueDate' => '2026-12-10',
        'dueTime' => null,
        'grade' => 'Aprobado',
        'evaluable' => true,
    ]);
});
