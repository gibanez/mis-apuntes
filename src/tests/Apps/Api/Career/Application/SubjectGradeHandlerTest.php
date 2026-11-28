<?php

declare(strict_types=1);

use Gaby\Apps\Api\Career\Application\CreateSubjectGrade\CreateSubjectGradeCommand;
use Gaby\Apps\Api\Career\Application\CreateSubjectGrade\CreateSubjectGradeHandler;
use Gaby\Apps\Api\Career\Application\DeleteSubjectGrade\DeleteSubjectGradeCommand;
use Gaby\Apps\Api\Career\Application\DeleteSubjectGrade\DeleteSubjectGradeHandler;
use Gaby\Apps\Api\Career\Application\ListSubjectGrades\ListSubjectGradesHandler;
use Gaby\Apps\Api\Career\Application\SubjectGradeInput;
use Gaby\Apps\Api\Career\Application\ListSubjectGrades\ListSubjectGradesQuery;
use Gaby\Apps\Api\Career\Application\UpdateSubjectGrade\UpdateSubjectGradeCommand;
use Gaby\Apps\Api\Career\Application\UpdateSubjectGrade\UpdateSubjectGradeHandler;
use Gaby\Apps\Api\Career\Domain\Career;
use Gaby\Apps\Api\Career\Domain\Exception\SubjectFileNotFoundException;
use Gaby\Apps\Api\Career\Domain\Exception\SubjectGradeNotFoundException;
use Gaby\Apps\Api\Career\Domain\Exception\SubjectNotFoundException;
use Gaby\Apps\Api\Career\Domain\Subject;
use Gaby\Apps\Api\Career\Domain\SubjectFile;
use Gaby\Tests\Apps\Api\Career\Doubles\ImmediateTransactionManager;
use Gaby\Tests\Apps\Api\Career\Doubles\InMemoryCareerRepository;
use Gaby\Tests\Apps\Api\Career\Doubles\InMemorySubjectFileRepository;
use Gaby\Tests\Apps\Api\Career\Doubles\InMemorySubjectGradeRepository;
use Gaby\Tests\Apps\Api\Career\Doubles\InMemorySubjectRepository;

function subjectGradeFixture(): array
{
    $careers = new InMemoryCareerRepository();
    $subjects = new InMemorySubjectRepository();
    $career = Career::create('Carrera');
    $careers->save($career);

    $subject = Subject::create($career->id(), 'Materia I');
    $otherSubject = Subject::create($career->id(), 'Materia II');
    $subjects->save($subject);
    $subjects->save($otherSubject);

    $files = new InMemorySubjectFileRepository();
    $image = SubjectFile::create($subject->id(), 'examen.jpg', 'media/examen.jpg', 'image/jpeg', 1024);
    $secondImage = SubjectFile::create($subject->id(), 'examen-2.jpg', 'media/examen-2.jpg', 'image/png', 1024);
    $pdf = SubjectFile::create($subject->id(), 'apunte.pdf', 'media/apunte.pdf', 'application/pdf', 2048);
    $otherImage = SubjectFile::create($otherSubject->id(), 'otro.jpg', 'media/otro.jpg', 'image/jpeg', 1024);
    $files->save($image);
    $files->save($secondImage);
    $files->save($pdf);
    $files->save($otherImage);

    $grades = new InMemorySubjectGradeRepository();
    $input = new SubjectGradeInput($subjects, $files);
    $transactions = new ImmediateTransactionManager();

    return [
        $subject,
        $otherSubject,
        $image,
        $secondImage,
        $pdf,
        $otherImage,
        $grades,
        new CreateSubjectGradeHandler($input, $grades, $transactions),
        new ListSubjectGradesHandler($subjects, $grades),
        new UpdateSubjectGradeHandler($input, $grades, $transactions),
        new DeleteSubjectGradeHandler($grades),
    ];
}

test('crea y lista calificaciones con sus imágenes', function (): void {
    [$subject, , $image, , , , , $create, $list] = subjectGradeFixture();

    $create->handle(new CreateSubjectGradeCommand(
        $subject->id(),
        '8,5',
        '2026-12-18',
        'Foto del examen',
        [$image->id()]
    ));

    $grades = $list->handle(new ListSubjectGradesQuery($subject->id()));

    expect($grades)->toHaveCount(1)
        ->and($grades[0]->grade())->toBe('8,5')
        ->and($grades[0]->fileIds())->toBe([$image->id()]);
});

test('actualiza una calificación reemplazando sus imágenes', function (): void {
    [$subject, , , $secondImage, , , , $create, , $update] = subjectGradeFixture();

    $grade = $create->handle(new CreateSubjectGradeCommand($subject->id(), '8', '2026-12-18', null));

    $updated = $update->handle(new UpdateSubjectGradeCommand(
        $subject->id(),
        $grade->id(),
        'Aprobado',
        '2026-12-20',
        'Segundo intento',
        [$secondImage->id()]
    ));

    expect($updated->grade())->toBe('Aprobado')
        ->and($updated->gradedAt())->toBe('2026-12-20')
        ->and($updated->description())->toBe('Segundo intento')
        ->and($updated->fileIds())->toBe([$secondImage->id()]);
});

test('borra una calificación', function (): void {
    [$subject, , $image, , , , $grades, $create, , , $delete] = subjectGradeFixture();

    $grade = $create->handle(new CreateSubjectGradeCommand(
        $subject->id(),
        '8',
        '2026-12-18',
        null,
        [$image->id()]
    ));
    $delete->handle(new DeleteSubjectGradeCommand($subject->id(), $grade->id()));

    expect($grades->findById($grade->id()))->toBeNull();
});

test('rechaza archivos que no son imágenes', function (): void {
    [$subject, , , , $pdf, , , $create] = subjectGradeFixture();

    $create->handle(new CreateSubjectGradeCommand(
        $subject->id(),
        '8',
        '2026-12-18',
        null,
        [$pdf->id()]
    ));
})->throws(InvalidArgumentException::class, 'Grade attachments must be images.');

test('rechaza imágenes de otra materia', function (): void {
    [$subject, , , , , $otherImage, , $create] = subjectGradeFixture();

    $create->handle(new CreateSubjectGradeCommand(
        $subject->id(),
        '8',
        '2026-12-18',
        null,
        [$otherImage->id()]
    ));
})->throws(SubjectFileNotFoundException::class);

test('rechaza una materia inexistente', function (): void {
    [, , , , , , , $create, $list] = subjectGradeFixture();

    $create->handle(new CreateSubjectGradeCommand('missing', '8', '2026-12-18', null));
})->throws(SubjectNotFoundException::class);

test('no permite editar ni borrar una calificación de otra materia', function (): void {
    [$subject, $otherSubject, , , , , , $create, , $update, $delete] = subjectGradeFixture();

    $grade = $create->handle(new CreateSubjectGradeCommand($subject->id(), '8', '2026-12-18', null));

    $update->handle(new UpdateSubjectGradeCommand(
        $otherSubject->id(),
        $grade->id(),
        '9',
        '2026-12-19',
        null
    ));
})->throws(SubjectGradeNotFoundException::class);
