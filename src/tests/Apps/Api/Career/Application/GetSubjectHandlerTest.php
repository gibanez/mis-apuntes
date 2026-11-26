<?php

declare(strict_types=1);

use Gaby\Apps\Api\Career\Application\GetSubject\GetSubjectHandler;
use Gaby\Apps\Api\Career\Application\GetSubject\GetSubjectQuery;
use Gaby\Apps\Api\Career\Domain\Career;
use Gaby\Apps\Api\Career\Domain\Exception\SubjectNotFoundException;
use Gaby\Apps\Api\Career\Domain\Subject;
use Gaby\Tests\Apps\Api\Career\Doubles\InMemoryCareerRepository;
use Gaby\Tests\Apps\Api\Career\Doubles\InMemorySubjectRepository;

test('no devuelve una materia de otra carrera', function (): void {
    $careers = new InMemoryCareerRepository();
    $subjects = new InMemorySubjectRepository();

    $first = Career::create('Ingenieria');
    $second = Career::create('Medicina');
    $careers->save($first);
    $careers->save($second);

    $subject = Subject::create($first->id(), 'Matematica I');
    $subjects->save($subject);

    $handler = new GetSubjectHandler($careers, $subjects);

    expect(function () use ($handler, $second, $subject): void {
        $handler->handle(new GetSubjectQuery($second->id(), $subject->id()));
    })->toThrow(SubjectNotFoundException::class);
});
