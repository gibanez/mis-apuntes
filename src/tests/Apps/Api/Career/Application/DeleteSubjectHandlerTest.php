<?php

declare(strict_types=1);

use Gaby\Apps\Api\Career\Application\DeleteSubject\DeleteSubjectCommand;
use Gaby\Apps\Api\Career\Application\DeleteSubject\DeleteSubjectHandler;
use Gaby\Apps\Api\Career\Domain\Career;
use Gaby\Apps\Api\Career\Domain\Exception\SubjectNotFoundException;
use Gaby\Apps\Api\Career\Domain\Subject;
use Gaby\Apps\Api\Career\Domain\SubjectFile;
use Gaby\Tests\Apps\Api\Career\Doubles\FakeSubjectFileStorage;
use Gaby\Tests\Apps\Api\Career\Doubles\ImmediateTransactionManager;
use Gaby\Tests\Apps\Api\Career\Doubles\InMemoryCareerRepository;
use Gaby\Tests\Apps\Api\Career\Doubles\InMemorySubjectFileRepository;
use Gaby\Tests\Apps\Api\Career\Doubles\InMemorySubjectRepository;

function deleteSubjectFixture(): array
{
    $careers = new InMemoryCareerRepository();
    $subjects = new InMemorySubjectRepository();
    $files = new InMemorySubjectFileRepository();
    $storage = new FakeSubjectFileStorage();

    $career = Career::create('Carrera');
    $careers->save($career);

    $subject = Subject::create($career->id(), 'Materia I');
    $subjects->save($subject);

    return [
        $careers,
        $career,
        $subject,
        $subjects,
        $files,
        $storage,
        new DeleteSubjectHandler(
            $careers,
            $subjects,
            $files,
            $storage,
            new ImmediateTransactionManager()
        ),
    ];
}

test('al borrar una materia se limpian sus archivos y su portada del disco', function (): void {
    [$careers, $career, $subject, $subjects, $files, $storage, $handler] = deleteSubjectFixture();

    $filePath = 'media/subjects/' . $subject->id() . '/apunte.pdf';
    $imagePath = 'media/subjects/' . $subject->id() . '/portada.jpg';

    $files->save(SubjectFile::create(
        $subject->id(),
        'apunte.pdf',
        $filePath,
        'application/pdf',
        128
    ));

    $subject->replaceImage($imagePath);
    $subjects->save($subject);

    $handler->handle(new DeleteSubjectCommand($career->id(), $subject->id()));

    expect($subjects->findById($subject->id()))->toBeNull();
    expect($storage->deletedPaths())->toBe([$filePath, $imagePath]);
});

test('no borra la materia si no pertenece a la carrera de la URL', function (): void {
    [$careers, $career, $subject, $subjects, , , $handler] = deleteSubjectFixture();

    $otherCareer = Career::create('Otra carrera');
    $careers->save($otherCareer);

    expect(function () use ($otherCareer, $subject, $handler): void {
        $handler->handle(new DeleteSubjectCommand($otherCareer->id(), $subject->id()));
    })->toThrow(SubjectNotFoundException::class);

    expect($subjects->findById($subject->id()))->not->toBeNull();
});
