<?php

declare(strict_types=1);

use Gaby\Apps\Api\Career\Domain\Exception\InvalidScheduleException;
use Gaby\Apps\Api\Career\Domain\Subject;

test('una materia sin horario es válida', function (): void {
    $subject = Subject::create('career-1', 'Matematica I');

    expect($subject->hasSchedule())->toBeFalse();
    expect($subject->schedules())->toHaveCount(0);
    expect($subject->toArray()['schedules'])->toBe([]);
});

test('acepta varios bloques y normaliza dia y hora', function (): void {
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
        [
            ['weekday' => 'Monday', 'startTime' => '09:00:00', 'endTime' => '11:00:00'],
            ['weekday' => 'wednesday', 'startTime' => '14:00', 'endTime' => '16:00'],
        ]
    );

    expect($subject->schedules())->toHaveCount(2);
    expect($subject->schedules()[0]->weekday())->toBe('monday');
    expect($subject->schedules()[0]->startTime())->toBe('09:00');
    expect($subject->schedules()[0]->endTime())->toBe('11:00');
    expect($subject->schedules()[1]->weekday())->toBe('wednesday');
    expect($subject->toArray()['schedules'][1]['startTime'])->toBe('14:00');
});

test('rechaza un bloque incompleto', function (): void {
    expect(function (): void {
        Subject::create('career-1', 'Matematica I', null, null, null, null, Subject::STATUS_ACTIVE, null, null, [
            ['weekday' => 'monday', 'startTime' => '09:00'],
        ]);
    })->toThrow(InvalidScheduleException::class);
});

test('rechaza un dia invalido', function (): void {
    expect(function (): void {
        Subject::create('career-1', 'Matematica I', null, null, null, null, Subject::STATUS_ACTIVE, null, null, [
            ['weekday' => 'lunes', 'startTime' => '09:00', 'endTime' => '11:00'],
        ]);
    })->toThrow(InvalidScheduleException::class);
});

test('rechaza horas invalidas', function (): void {
    expect(function (): void {
        Subject::create('career-1', 'Matematica I', null, null, null, null, Subject::STATUS_ACTIVE, null, null, [
            ['weekday' => 'monday', 'startTime' => '25:00', 'endTime' => '11:00'],
        ]);
    })->toThrow(InvalidScheduleException::class);
});

test('rechaza que el fin sea anterior o igual al inicio', function (): void {
    expect(function (): void {
        Subject::create('career-1', 'Matematica I', null, null, null, null, Subject::STATUS_ACTIVE, null, null, [
            ['weekday' => 'monday', 'startTime' => '11:00', 'endTime' => '09:00'],
        ]);
    })->toThrow(InvalidScheduleException::class);

    expect(function (): void {
        Subject::create('career-1', 'Matematica I', null, null, null, null, Subject::STATUS_ACTIVE, null, null, [
            ['weekday' => 'monday', 'startTime' => '09:00', 'endTime' => '09:00'],
        ]);
    })->toThrow(InvalidScheduleException::class);
});

test('actualizar reemplaza todos los bloques y permite quitarlos', function (): void {
    $subject = Subject::create('career-1', 'Matematica I', null, null, null, null, Subject::STATUS_ACTIVE, null, null, [
        ['weekday' => 'monday', 'startTime' => '09:00', 'endTime' => '11:00'],
    ]);

    $subject->updateDetails(
        'Matematica I',
        null,
        1,
        6,
        96,
        Subject::STATUS_ACTIVE,
        null,
        null,
        [
            ['weekday' => 'tuesday', 'startTime' => '14:00', 'endTime' => '16:00'],
            ['weekday' => 'friday', 'startTime' => '08:00', 'endTime' => '10:00'],
        ]
    );
    expect($subject->schedules())->toHaveCount(2);
    expect($subject->schedules()[0]->weekday())->toBe('tuesday');

    $subject->updateDetails('Matematica I', null, 1, 6, 96, Subject::STATUS_ACTIVE);
    expect($subject->hasSchedule())->toBeFalse();
});
