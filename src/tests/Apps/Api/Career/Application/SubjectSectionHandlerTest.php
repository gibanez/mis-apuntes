<?php

declare(strict_types=1);

use Gaby\Apps\Api\Career\Application\CreateSubjectSection\CreateSubjectSectionCommand;
use Gaby\Apps\Api\Career\Application\CreateSubjectSection\CreateSubjectSectionHandler;
use Gaby\Apps\Api\Career\Application\DeleteSubjectSection\DeleteSubjectSectionCommand;
use Gaby\Apps\Api\Career\Application\DeleteSubjectSection\DeleteSubjectSectionHandler;
use Gaby\Apps\Api\Career\Application\ListSubjectSections\ListSubjectSectionsHandler;
use Gaby\Apps\Api\Career\Application\ListSubjectSections\ListSubjectSectionsQuery;
use Gaby\Apps\Api\Career\Application\SubjectSectionInput;
use Gaby\Apps\Api\Career\Application\UpdateSubjectSection\UpdateSubjectSectionCommand;
use Gaby\Apps\Api\Career\Application\UpdateSubjectSection\UpdateSubjectSectionHandler;
use Gaby\Apps\Api\Career\Domain\Career;
use Gaby\Apps\Api\Career\Domain\Exception\SubjectFileNotFoundException;
use Gaby\Apps\Api\Career\Domain\Exception\SubjectNotFoundException;
use Gaby\Apps\Api\Career\Domain\Exception\SubjectSectionNotFoundException;
use Gaby\Apps\Api\Career\Domain\Subject;
use Gaby\Apps\Api\Career\Domain\SubjectFile;
use Gaby\Tests\Apps\Api\Career\Doubles\ImmediateTransactionManager;
use Gaby\Tests\Apps\Api\Career\Doubles\InMemoryCareerRepository;
use Gaby\Tests\Apps\Api\Career\Doubles\InMemorySubjectFileRepository;
use Gaby\Tests\Apps\Api\Career\Doubles\InMemorySubjectRepository;
use Gaby\Tests\Apps\Api\Career\Doubles\InMemorySubjectSectionRepository;

function subjectSectionFixture(): array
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
    $file = SubjectFile::create($subject->id(), 'apunte.pdf', 'x/apunte.pdf', 'application/pdf', 128);
    $otherFile = SubjectFile::create(
        $otherSubject->id(),
        'otro.pdf',
        'x/otro.pdf',
        'application/pdf',
        128
    );
    $files->save($file);
    $files->save($otherFile);

    $sections = new InMemorySubjectSectionRepository();
    $transactions = new ImmediateTransactionManager();
    $input = new SubjectSectionInput($subjects, $files);

    return [
        $subject,
        $otherSubject,
        $file,
        $otherFile,
        $sections,
        new CreateSubjectSectionHandler($sections, $input, $transactions),
        new ListSubjectSectionsHandler($subjects, $sections),
        new UpdateSubjectSectionHandler($sections, $input, $transactions),
        new DeleteSubjectSectionHandler($sections),
    ];
}

test('una sección guarda sus notas y vincula archivos existentes de la materia', function (): void {
    [$subject, , $file, , $sections, $create, $list] = subjectSectionFixture();

    $section = $create->handle(new CreateSubjectSectionCommand(
        $subject->id(),
        'Parcial 1',
        [$file->id(), $file->id()],
        [
            ['title' => 'Teoría', 'content' => 'Resumen del tema 1.'],
            ['title' => null, 'content' => 'Traer la lista de ejercicios.'],
        ]
    ));

    expect($sections->findById($section->id()))->not->toBeNull();
    expect($section->title())->toBe('Parcial 1');
    expect($section->fileIds())->toBe([$file->id()]);
    expect($section->notes())->toHaveCount(2);
    expect($section->notes()[0]->title())->toBe('Teoría');
    expect($section->notes()[1]->title())->toBeNull();
    expect($list->handle(new ListSubjectSectionsQuery($subject->id())))->toHaveCount(1);
});

test('las notas pueden marcarse como generadas por IA', function (): void {
    [$subject, , , , $sections, $create] = subjectSectionFixture();

    $section = $create->handle(new CreateSubjectSectionCommand(
        $subject->id(),
        'Parcial 2',
        [],
        [
            ['title' => 'Resumen IA', 'content' => 'Generado por el asistente.', 'source' => 'ai'],
            ['title' => 'Manual', 'content' => 'Escrita a mano.'],
        ]
    ));

    expect($section->notes()[0]->source())->toBe('ai');
    expect($section->notes()[0]->isAiGenerated())->toBeTrue();
    expect($section->notes()[0]->toArray()['source'])->toBe('ai');
    expect($section->notes()[1]->source())->toBe('manual');
    expect($sections->findById($section->id())->notes()[0]->source())->toBe('ai');
});

test('editar una nota mantiene su origen IA', function (): void {
    [$subject, , , , , $create, , $update] = subjectSectionFixture();

    $section = $create->handle(new CreateSubjectSectionCommand(
        $subject->id(),
        'Parcial 3',
        [],
        [['title' => 'Resumen IA', 'content' => 'Texto original.', 'source' => 'ai']]
    ));

    $updated = $update->handle(new UpdateSubjectSectionCommand(
        $subject->id(),
        $section->id(),
        'Parcial 3',
        [],
        [['title' => 'Resumen IA', 'content' => 'Texto editado.', 'source' => 'ai']]
    ));

    expect($updated->notes()[0]->content())->toBe('Texto editado.');
    expect($updated->notes()[0]->source())->toBe('ai');
});

test('un origen de nota desconocido se rechaza', function (): void {
    [$subject, , , , , $create] = subjectSectionFixture();

    $create->handle(new CreateSubjectSectionCommand(
        $subject->id(),
        'Parcial 4',
        [],
        [['title' => null, 'content' => 'Nota.', 'source' => 'otro']]
    ));
})->throws(InvalidArgumentException::class);

test('editar una sección reemplaza notas y archivos', function (): void {
    [$subject, , $file, $otherFile, $sections, $create, , $update] = subjectSectionFixture();

    $section = $create->handle(new CreateSubjectSectionCommand(
        $subject->id(),
        'Primer semestre',
        [$file->id()],
        [['title' => 'Vieja', 'content' => 'Nota anterior.']]
    ));

    $updated = $update->handle(new UpdateSubjectSectionCommand(
        $subject->id(),
        $section->id(),
        'Segundo semestre',
        [],
        [['title' => null, 'content' => 'Nota nueva.']]
    ));

    expect($updated->title())->toBe('Segundo semestre');
    expect($updated->fileIds())->toBe([]);
    expect($updated->notes())->toHaveCount(1);
    expect($updated->notes()[0]->content())->toBe('Nota nueva.');
    expect($sections->findById($section->id())->notes()[0]->content())->toBe('Nota nueva.');
    expect($updated->notes()[0]->id())->not->toBe($section->notes()[0]->id());
    expect($otherFile->id())->not->toBe($file->id());
});

test('no se puede vincular un archivo de otra materia', function (): void {
    [$subject, , , $otherFile, , $create] = subjectSectionFixture();

    $create->handle(new CreateSubjectSectionCommand(
        $subject->id(),
        'Parcial 1',
        [$otherFile->id()]
    ));
})->throws(SubjectFileNotFoundException::class);

test('borrar una sección exige que pertenezca a la materia de la URL', function (): void {
    [$subject, $otherSubject, , , $sections, $create, , , $delete] = subjectSectionFixture();

    $section = $create->handle(new CreateSubjectSectionCommand($subject->id(), 'Parcial 1'));

    try {
        $delete->handle(new DeleteSubjectSectionCommand($otherSubject->id(), $section->id()));
        $this->fail('Expected an exception.');
    } catch (SubjectSectionNotFoundException $error) {
        expect($sections->findById($section->id()))->not->toBeNull();
    }

    $delete->handle(new DeleteSubjectSectionCommand($subject->id(), $section->id()));
    expect($sections->findById($section->id()))->toBeNull();
});

test('listar secciones de una materia inexistente falla', function (): void {
    [, , , , , , $list] = subjectSectionFixture();

    $list->handle(new ListSubjectSectionsQuery('missing-subject'));
})->throws(SubjectNotFoundException::class);
