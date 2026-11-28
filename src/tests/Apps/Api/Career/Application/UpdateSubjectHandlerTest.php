<?php

declare(strict_types=1);

use Gaby\Apps\Api\Career\Application\UpdateSubject\UpdateSubjectCommand;
use Gaby\Apps\Api\Career\Application\UpdateSubject\UpdateSubjectHandler;
use Gaby\Apps\Api\Career\Domain\Career;
use Gaby\Apps\Api\Career\Domain\Subject;
use Gaby\Tests\Apps\Api\Career\Doubles\ImmediateTransactionManager;
use Gaby\Tests\Apps\Api\Career\Doubles\InMemoryCareerRepository;
use Gaby\Tests\Apps\Api\Career\Doubles\InMemorySubjectRepository;
use Gaby\Tests\Apps\Api\Career\Doubles\InMemorySubjectYearGroupRepository;

test('actualiza el detalle academico de una materia', function (): void {
    $careers = new InMemoryCareerRepository();
    $subjects = new InMemorySubjectRepository();

    $career = Career::create('Ingenieria');
    $careers->save($career);

    $subject = Subject::create($career->id(), 'Matematica I');
    $subjects->save($subject);

    $handler = new UpdateSubjectHandler($careers, $subjects, new ImmediateTransactionManager(), new InMemorySubjectYearGroupRepository());
    $updated = $handler->handle(new UpdateSubjectCommand(
        $career->id(),
        $subject->id(),
        'Matematica II',
        'Segundo semestre',
        2,
        8,
        128,
        Subject::STATUS_ACTIVE,
        null,
        null,
        [],
        Subject::KIND_PROMOTIONAL
    ));

    expect($updated->name())->toBe('Matematica II');
    expect($updated->kind())->toBe(Subject::KIND_PROMOTIONAL);
    expect($updated->semester())->toBe(2);
    expect($updated->credits())->toBe(8);
    expect($updated->workloadHours())->toBe(128);
    expect($subjects->findById($subject->id())->name())->toBe('Matematica II');
});
