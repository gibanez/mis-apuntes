<?php

declare(strict_types=1);

use Gaby\Apps\Api\Career\Application\CreateSubject\CreateSubjectCommand;
use Gaby\Apps\Api\Career\Application\CreateSubject\CreateSubjectHandler;
use Gaby\Apps\Api\Career\Application\CreateSubjectYearGroup\CreateSubjectYearGroupCommand;
use Gaby\Apps\Api\Career\Application\CreateSubjectYearGroup\CreateSubjectYearGroupHandler;
use Gaby\Apps\Api\Career\Application\DeleteSubjectYearGroup\DeleteSubjectYearGroupCommand;
use Gaby\Apps\Api\Career\Application\DeleteSubjectYearGroup\DeleteSubjectYearGroupHandler;
use Gaby\Apps\Api\Career\Application\ListSubjectYearGroups\ListSubjectYearGroupsHandler;
use Gaby\Apps\Api\Career\Application\ListSubjectYearGroups\ListSubjectYearGroupsQuery;
use Gaby\Apps\Api\Career\Application\UpdateSubjectYearGroup\UpdateSubjectYearGroupCommand;
use Gaby\Apps\Api\Career\Application\UpdateSubjectYearGroup\UpdateSubjectYearGroupHandler;
use Gaby\Apps\Api\Career\Domain\Career;
use Gaby\Apps\Api\Career\Domain\Exception\CareerNotFoundException;
use Gaby\Apps\Api\Career\Domain\Exception\SubjectYearGroupNotFoundException;
use Gaby\Apps\Api\Career\Domain\Subject;
use Gaby\Tests\Apps\Api\Career\Doubles\ImmediateTransactionManager;
use Gaby\Tests\Apps\Api\Career\Doubles\InMemoryCareerRepository;
use Gaby\Tests\Apps\Api\Career\Doubles\InMemorySubjectRepository;
use Gaby\Tests\Apps\Api\Career\Doubles\InMemorySubjectYearGroupRepository;

/**
 * @return array{0: InMemoryCareerRepository, 1: InMemorySubjectYearGroupRepository, 2: Career}
 */
function yearGroupFixture(): array
{
    $careers = new InMemoryCareerRepository();
    $groups = new InMemorySubjectYearGroupRepository();
    $career = Career::create('Educacion especial');
    $careers->save($career);

    return [$careers, $groups, $career];
}

test('crea grupos por carrera con slugs únicos y los lista', function (): void {
    [$careers, $groups, $career] = yearGroupFixture();
    $handler = new CreateSubjectYearGroupHandler($careers, $groups);

    $first = $handler->handle(new CreateSubjectYearGroupCommand($career->id(), 'Anio 1'));
    $second = $handler->handle(new CreateSubjectYearGroupCommand($career->id(), 'Anio 1'));

    expect($first->slug())->toBe('anio-1')
        ->and($second->slug())->toBe('anio-1-2');

    $listed = (new ListSubjectYearGroupsHandler($careers, $groups))
        ->handle(new ListSubjectYearGroupsQuery($career->id()));

    expect($listed)->toHaveCount(2)
        ->and($listed[0]->name())->toBe('Anio 1');
});

test('no crea un grupo en una carrera inexistente', function (): void {
    [$careers, $groups] = yearGroupFixture();
    $handler = new CreateSubjectYearGroupHandler($careers, $groups);

    expect(function () use ($handler): void {
        $handler->handle(new CreateSubjectYearGroupCommand('missing-career', 'Anio 1'));
    })->toThrow(CareerNotFoundException::class);
});

test('editar un grupo conserva el slug y puede mover sus materias a otro grupo', function (): void {
    [$careers, $groups, $career] = yearGroupFixture();
    $create = new CreateSubjectYearGroupHandler($careers, $groups);
    $first = $create->handle(new CreateSubjectYearGroupCommand($career->id(), 'Anio 1'));
    $second = $create->handle(new CreateSubjectYearGroupCommand($career->id(), 'Anio 2'));

    $subjects = new InMemorySubjectRepository();
    $createSubject = new CreateSubjectHandler(
        $careers,
        $subjects,
        new ImmediateTransactionManager(),
        $groups
    );
    $subject = $createSubject->handle(new CreateSubjectCommand(
        $career->id(),
        'Psicologia',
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
        $first->id()
    ));
    $groups->assignSubject($subject->id(), $first->id());

    $handler = new UpdateSubjectYearGroupHandler($careers, $groups, new ImmediateTransactionManager());
    $updated = $handler->handle(new UpdateSubjectYearGroupCommand(
        $career->id(),
        $first->id(),
        'Primer año',
        $second->id()
    ));

    expect($updated->slug())->toBe('anio-1')
        ->and($updated->name())->toBe('Primer año')
        ->and($groups->subjectGroup($subject->id()))->toBe($second->id());
});

test('borrar un grupo deja sus materias sin agrupar', function (): void {
    [$careers, $groups, $career] = yearGroupFixture();
    $group = (new CreateSubjectYearGroupHandler($careers, $groups))
        ->handle(new CreateSubjectYearGroupCommand($career->id(), 'Anio 1'));
    $groups->assignSubject('subject-1', $group->id());

    (new DeleteSubjectYearGroupHandler($careers, $groups, new ImmediateTransactionManager()))
        ->handle(new DeleteSubjectYearGroupCommand($career->id(), $group->id()));

    expect($groups->findById($group->id()))->toBeNull()
        ->and($groups->subjectGroup('subject-1'))->toBeNull();
});

test('no permite editar ni borrar un grupo de otra carrera', function (): void {
    [$careers, $groups, $career] = yearGroupFixture();
    $otherCareer = Career::create('Otra carrera');
    $careers->save($otherCareer);

    $group = (new CreateSubjectYearGroupHandler($careers, $groups))
        ->handle(new CreateSubjectYearGroupCommand($otherCareer->id(), 'Anio 1'));
    $transactions = new ImmediateTransactionManager();

    expect(function () use ($careers, $groups, $transactions, $career, $group): void {
        (new UpdateSubjectYearGroupHandler($careers, $groups, $transactions))->handle(
            new UpdateSubjectYearGroupCommand($career->id(), $group->id(), 'Anio 1')
        );
    })->toThrow(SubjectYearGroupNotFoundException::class);

    expect(function () use ($careers, $groups, $transactions, $career, $group): void {
        (new DeleteSubjectYearGroupHandler($careers, $groups, $transactions))->handle(
            new DeleteSubjectYearGroupCommand($career->id(), $group->id())
        );
    })->toThrow(SubjectYearGroupNotFoundException::class);
});
