<?php

declare(strict_types=1);

use Gaby\Apps\Api\Career\Application\CreateSubject\CreateSubjectCommand;
use Gaby\Apps\Api\Career\Application\CreateSubject\CreateSubjectHandler;
use Gaby\Apps\Api\Career\Application\UpdateSubject\UpdateSubjectCommand;
use Gaby\Apps\Api\Career\Application\UpdateSubject\UpdateSubjectHandler;
use Gaby\Apps\Api\Career\Domain\Career;
use Gaby\Apps\Api\Career\Domain\Exception\InvalidScheduleException;
use Gaby\Apps\Api\Career\Domain\Subject;
use Gaby\Tests\Apps\Api\Career\Doubles\ImmediateTransactionManager;
use Gaby\Tests\Apps\Api\Career\Doubles\InMemoryCareerRepository;
use Gaby\Tests\Apps\Api\Career\Doubles\InMemorySubjectRepository;
use Gaby\Tests\Apps\Api\Career\Doubles\InMemorySubjectYearGroupRepository;

function subjectScheduleFixture(): array
{
    $careers = new InMemoryCareerRepository();
    $subjects = new InMemorySubjectRepository();
    $career = Career::create('Ingenieria');
    $careers->save($career);

    return [$careers, $subjects, $career];
}

test('el caso de uso persiste varios bloques y el docente', function (): void {
    [$careers, $subjects, $career] = subjectScheduleFixture();

    $handler = new CreateSubjectHandler($careers, $subjects, new ImmediateTransactionManager(), new InMemorySubjectYearGroupRepository());
    $subject = $handler->handle(new CreateSubjectCommand(
        $career->id(),
        'Matematica I',
        null,
        1,
        6,
        96,
        Subject::STATUS_ACTIVE,
        'Ana Lopez',
        '+541112345678',
        [
            ['weekday' => 'wednesday', 'startTime' => '08:30', 'endTime' => '10:30'],
            ['weekday' => 'friday', 'startTime' => '15:00', 'endTime' => '17:00'],
        ]
    ));

    $stored = $subjects->findById($subject->id());
    expect($stored)->not->toBeNull();
    expect($stored->teacherName())->toBe('Ana Lopez');
    expect($stored->teacherPhone())->toBe('+541112345678');
    expect($stored->schedules())->toHaveCount(2);
    expect($stored->schedules()[0]->weekday())->toBe('wednesday');
    expect($stored->schedules()[1]->startTime())->toBe('15:00');
});

test('el caso de uso de edicion reemplaza y limpia los bloques', function (): void {
    [$careers, $subjects, $career] = subjectScheduleFixture();

    $create = new CreateSubjectHandler($careers, $subjects, new ImmediateTransactionManager(), new InMemorySubjectYearGroupRepository());
    $subject = $create->handle(new CreateSubjectCommand(
        $career->id(),
        'Fisica I',
        null,
        null,
        null,
        null,
        Subject::STATUS_ACTIVE
    ));

    $update = new UpdateSubjectHandler($careers, $subjects, new ImmediateTransactionManager(), new InMemorySubjectYearGroupRepository());
    $updated = $update->handle(new UpdateSubjectCommand(
        $career->id(),
        $subject->id(),
        'Fisica I',
        null,
        1,
        6,
        96,
        Subject::STATUS_ACTIVE,
        null,
        null,
        [
            ['weekday' => 'tuesday', 'startTime' => '10:00', 'endTime' => '12:00'],
            ['weekday' => 'thursday', 'startTime' => '10:00', 'endTime' => '12:00'],
        ]
    ));
    expect($updated->schedules())->toHaveCount(2);
    expect($subjects->findById($subject->id())->schedules()[1]->weekday())->toBe('thursday');

    $cleared = $update->handle(new UpdateSubjectCommand(
        $career->id(),
        $subject->id(),
        'Fisica I',
        null,
        1,
        6,
        96,
        Subject::STATUS_ACTIVE
    ));
    expect($cleared->hasSchedule())->toBeFalse();
    expect($subjects->findById($subject->id())->schedules())->toBe([]);
});

test('el caso de uso rechaza un bloque incompleto', function (): void {
    [$careers, $subjects, $career] = subjectScheduleFixture();

    $handler = new CreateSubjectHandler($careers, $subjects, new ImmediateTransactionManager(), new InMemorySubjectYearGroupRepository());

    expect(function () use ($handler, $career): void {
        $handler->handle(new CreateSubjectCommand(
            $career->id(),
            'Matematica I',
            null,
            null,
            null,
            null,
            Subject::STATUS_ACTIVE,
            null,
            null,
            [['weekday' => 'monday']]
        ));
    })->toThrow(InvalidScheduleException::class);
});
