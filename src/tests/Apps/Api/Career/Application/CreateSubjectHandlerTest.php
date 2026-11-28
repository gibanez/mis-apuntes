<?php

declare(strict_types=1);

use Gaby\Apps\Api\Career\Application\CreateSubject\CreateSubjectCommand;
use Gaby\Apps\Api\Career\Application\CreateSubject\CreateSubjectHandler;
use Gaby\Apps\Api\Career\Domain\Career;
use Gaby\Apps\Api\Career\Domain\Exception\CareerNotFoundException;
use Gaby\Apps\Api\Career\Domain\Subject;
use Gaby\Tests\Apps\Api\Career\Doubles\ImmediateTransactionManager;
use Gaby\Tests\Apps\Api\Career\Doubles\InMemoryCareerRepository;
use Gaby\Tests\Apps\Api\Career\Doubles\InMemorySubjectRepository;
use Gaby\Tests\Apps\Api\Career\Doubles\InMemorySubjectYearGroupRepository;

test('crea una materia dentro de una carrera', function (): void {
    $careers = new InMemoryCareerRepository();
    $subjects = new InMemorySubjectRepository();
    $career = Career::create('Ingenieria');
    $careers->save($career);

    $handler = new CreateSubjectHandler($careers, $subjects, new ImmediateTransactionManager(), new InMemorySubjectYearGroupRepository());
    $subject = $handler->handle(new CreateSubjectCommand(
        $career->id(),
        'Matematica I',
        'Primer semestre',
        1,
        6,
        96,
        \Gaby\Apps\Api\Career\Domain\Subject::STATUS_ACTIVE
    ));

    expect($subject->careerId())->toBe($career->id());
    expect($subject->semester())->toBe(1);
    expect($subject->credits())->toBe(6);
    expect($subject->kind())->toBe(Subject::KIND_REGULAR);
    expect($subjects->findAllByCareer($career->id()))->toHaveCount(1);
});

test('crea una materia promocional', function (): void {
    $careers = new InMemoryCareerRepository();
    $subjects = new InMemorySubjectRepository();
    $career = Career::create('Ingenieria');
    $careers->save($career);

    $handler = new CreateSubjectHandler($careers, $subjects, new ImmediateTransactionManager(), new InMemorySubjectYearGroupRepository());
    $subject = $handler->handle(new CreateSubjectCommand(
        $career->id(),
        'Matematica I',
        null,
        1,
        6,
        96,
        Subject::STATUS_ACTIVE,
        null,
        null,
        [],
        Subject::KIND_PROMOTIONAL
    ));

    expect($subject->kind())->toBe(Subject::KIND_PROMOTIONAL);
    expect($subject->isPromotional())->toBeTrue();
    expect($subject->toArray()['kind'])->toBe(Subject::KIND_PROMOTIONAL);
});

test('rechaza crear una materia en una carrera inexistente', function (): void {
    $handler = new CreateSubjectHandler(
        new InMemoryCareerRepository(),
        new InMemorySubjectRepository(),
        new ImmediateTransactionManager(),
        new InMemorySubjectYearGroupRepository()
    );

    expect(function () use ($handler): void {
        $handler->handle(new CreateSubjectCommand(
            'missing-career',
            'Matematica I',
            null,
            1,
            6,
            96,
            \Gaby\Apps\Api\Career\Domain\Subject::STATUS_ACTIVE
        ));
    })->toThrow(CareerNotFoundException::class);
});

test('guarda el email del docente con la materia', function (): void {
    $careers = new InMemoryCareerRepository();
    $subjects = new InMemorySubjectRepository();
    $career = Career::create('Ingenieria');
    $careers->save($career);

    $handler = new CreateSubjectHandler($careers, $subjects, new ImmediateTransactionManager(), new InMemorySubjectYearGroupRepository());
    $subject = $handler->handle(new CreateSubjectCommand(
        $career->id(),
        'Matematica I',
        null,
        null,
        null,
        null,
        Subject::STATUS_ACTIVE,
        'Ana Lopez',
        '+541112345678',
        [],
        Subject::KIND_REGULAR,
        null,
        null,
        'ana.lopez@example.com'
    ));

    expect($subject->teacherEmail())->toBe('ana.lopez@example.com');
    expect($subject->toArray()['teacherEmail'])->toBe('ana.lopez@example.com');
    expect($subjects->findById($subject->id())->teacherEmail())->toBe('ana.lopez@example.com');
});
