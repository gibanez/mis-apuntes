<?php

declare(strict_types=1);

use Gaby\Apps\Api\Career\Application\CreateSubjectReminder\CreateSubjectReminderCommand;
use Gaby\Apps\Api\Career\Application\CreateSubjectReminder\CreateSubjectReminderHandler;
use Gaby\Apps\Api\Career\Application\DeleteSubjectReminder\DeleteSubjectReminderCommand;
use Gaby\Apps\Api\Career\Application\DeleteSubjectReminder\DeleteSubjectReminderHandler;
use Gaby\Apps\Api\Career\Application\ListSubjectReminders\ListSubjectRemindersHandler;
use Gaby\Apps\Api\Career\Application\ListSubjectReminders\ListSubjectRemindersQuery;
use Gaby\Apps\Api\Career\Application\UpdateSubjectReminder\UpdateSubjectReminderCommand;
use Gaby\Apps\Api\Career\Application\UpdateSubjectReminder\UpdateSubjectReminderHandler;
use Gaby\Apps\Api\Career\Domain\Career;
use Gaby\Apps\Api\Career\Domain\Exception\SubjectNotFoundException;
use Gaby\Apps\Api\Career\Domain\Exception\SubjectReminderNotFoundException;
use Gaby\Apps\Api\Career\Domain\Subject;
use Gaby\Tests\Apps\Api\Career\Doubles\InMemoryCareerRepository;
use Gaby\Tests\Apps\Api\Career\Doubles\InMemorySubjectReminderRepository;
use Gaby\Tests\Apps\Api\Career\Doubles\InMemorySubjectRepository;

function subjectReminderFixture(): array
{
    $careers = new InMemoryCareerRepository();
    $subjects = new InMemorySubjectRepository();
    $career = Career::create('Carrera');
    $careers->save($career);

    $subject = Subject::create($career->id(), 'Materia I');
    $otherSubject = Subject::create($career->id(), 'Materia II');
    $subjects->save($subject);
    $subjects->save($otherSubject);

    $reminders = new InMemorySubjectReminderRepository();

    return [
        $subject,
        $otherSubject,
        $reminders,
        new CreateSubjectReminderHandler($subjects, $reminders),
        new ListSubjectRemindersHandler($subjects, $reminders),
        new UpdateSubjectReminderHandler($reminders),
        new DeleteSubjectReminderHandler($reminders),
    ];
}

test('crea y lista recordatorios ordenados por fecha', function (): void {
    [$subject, , , $create, $list] = subjectReminderFixture();

    $create->handle(new CreateSubjectReminderCommand(
        $subject->id(), 'exam', 'Final', 'Temas 1 a 5', '2026-12-20', '10:00', '8'
    ));
    $create->handle(new CreateSubjectReminderCommand(
        $subject->id(), 'talk', 'Charla de carreras', null, '2026-11-30', null, null
    ));

    $reminders = $list->handle(new ListSubjectRemindersQuery($subject->id()));

    expect($reminders)->toHaveCount(2)
        ->and($reminders[0]->title())->toBe('Charla de carreras')
        ->and($reminders[1]->type())->toBe('exam')
        ->and($reminders[1]->grade())->toBe('8');
});

test('actualiza un recordatorio y registra la nota conseguida', function (): void {
    [$subject, , , $create, , $update] = subjectReminderFixture();

    $reminder = $create->handle(new CreateSubjectReminderCommand(
        $subject->id(), 'homework', 'TP 1', null, '2026-12-20', null, null
    ));

    $updated = $update->handle(new UpdateSubjectReminderCommand(
        $subject->id(),
        $reminder->id(),
        'homework',
        'TP 1 (entregado)',
        'Entregado en clase',
        '2026-12-18',
        '11:00',
        'Aprobado'
    ));

    expect($updated->title())->toBe('TP 1 (entregado)')
        ->and($updated->dueDate())->toBe('2026-12-18')
        ->and($updated->grade())->toBe('Aprobado');
});

test('borra un recordatorio', function (): void {
    [$subject, , $reminders, $create, , , $delete] = subjectReminderFixture();

    $reminder = $create->handle(new CreateSubjectReminderCommand(
        $subject->id(), 'partial', 'Parcial 1', null, '2026-12-20', null, '7'
    ));
    $delete->handle(new DeleteSubjectReminderCommand($subject->id(), $reminder->id()));

    expect($reminders->findById($reminder->id()))->toBeNull();
});

test('no crea ni lista recordatorios de una materia inexistente', function (): void {
    [, , , $create, $list] = subjectReminderFixture();

    $create->handle(new CreateSubjectReminderCommand(
        'missing', 'exam', 'Final', null, '2026-12-20', null, null
    ));
})->throws(SubjectNotFoundException::class);

test('no lista recordatorios de una materia inexistente', function (): void {
    [, , , , $list] = subjectReminderFixture();

    $list->handle(new ListSubjectRemindersQuery('missing'));
})->throws(SubjectNotFoundException::class);

test('no permite editar ni borrar un recordatorio de otra materia', function (): void {
    [$subject, $otherSubject, , $create, , $update, $delete] = subjectReminderFixture();

    $reminder = $create->handle(new CreateSubjectReminderCommand(
        $subject->id(), 'exam', 'Final', null, '2026-12-20', null, null
    ));

    $update->handle(new UpdateSubjectReminderCommand(
        $otherSubject->id(),
        $reminder->id(),
        'exam',
        'Final',
        null,
        '2026-12-20',
        null,
        null
    ));
})->throws(SubjectReminderNotFoundException::class);

test('no permite borrar un recordatorio de otra materia', function (): void {
    [$subject, $otherSubject, , $create, , , $delete] = subjectReminderFixture();

    $reminder = $create->handle(new CreateSubjectReminderCommand(
        $subject->id(), 'exam', 'Final', null, '2026-12-20', null, null
    ));

    $delete->handle(new DeleteSubjectReminderCommand($otherSubject->id(), $reminder->id()));
})->throws(SubjectReminderNotFoundException::class);

test('rechaza datos inválidos al crear un recordatorio', function (): void {
    [$subject, , , $create] = subjectReminderFixture();

    $create->handle(new CreateSubjectReminderCommand(
        $subject->id(), 'otro', 'Final', null, '2026-12-20', null, null
    ));
})->throws(InvalidArgumentException::class, 'Invalid reminder type.');
