<?php

declare(strict_types=1);

use Gaby\Apps\Api\Career\Application\DeleteSubjectFile\DeleteSubjectFileCommand;
use Gaby\Apps\Api\Career\Application\DeleteSubjectFile\DeleteSubjectFileHandler;
use Gaby\Apps\Api\Career\Application\ConvertSubjectFileToPdf\ConvertSubjectFileToPdfHandler;
use Gaby\Apps\Api\Career\Application\UploadSubjectFile\UploadSubjectFileCommand;
use Gaby\Apps\Api\Career\Application\UploadSubjectFile\UploadSubjectFileHandler;
use Gaby\Apps\Api\Career\Application\EnqueueSubjectFileMarkdown\EnqueueSubjectFileMarkdownCommand;
use Gaby\Apps\Api\Career\Application\EnqueueSubjectFileMarkdown\EnqueueSubjectFileMarkdownHandler;
use Gaby\Apps\Api\Career\Domain\Career;
use Gaby\Apps\Api\Career\Domain\Exception\SubjectFileNotFoundException;
use Gaby\Apps\Api\Career\Domain\Exception\SubjectNotFoundException;
use Gaby\Apps\Api\Career\Domain\Exception\SubjectSectionNotFoundException;
use Gaby\Apps\Api\Career\Domain\Subject;
use Gaby\Apps\Api\Career\Domain\SubjectFile;
use Gaby\Apps\Api\Career\Domain\SubjectSection;
use Gaby\Tests\Apps\Api\Career\Doubles\FakeSubjectFileMarkdownEnqueuer;
use Gaby\Tests\Apps\Api\Career\Doubles\FakeDocumentToPdfConverter;
use Gaby\Tests\Apps\Api\Career\Doubles\FakeSubjectFileStorage;
use Gaby\Tests\Apps\Api\Career\Doubles\InMemoryCareerRepository;
use Gaby\Tests\Apps\Api\Career\Doubles\InMemorySubjectFileRepository;
use Gaby\Tests\Apps\Api\Career\Doubles\InMemorySubjectRepository;
use Gaby\Tests\Apps\Api\Career\Doubles\InMemorySubjectSectionRepository;

function subjectFileUploadFixture(): array
{
    $careers = new InMemoryCareerRepository();
    $subjects = new InMemorySubjectRepository();
    $career = Career::create('Carrera');
    $careers->save($career);
    $subject = Subject::create($career->id(), 'Materia I');
    $subjects->save($subject);

    $files = new InMemorySubjectFileRepository();
    $sections = new InMemorySubjectSectionRepository();
    $storage = new FakeSubjectFileStorage();
    $enqueuer = new FakeSubjectFileMarkdownEnqueuer();

    return [
        $subject,
        $files,
        $storage,
        new UploadSubjectFileHandler($subjects, $files, $sections, $storage, $enqueuer),
        new DeleteSubjectFileHandler($files, $storage),
        $enqueuer,
        $sections,
    ];
}

test('el caso de uso guarda el archivo asociado a la materia', function (): void {
    [$subject, $files, $storage, $upload] = subjectFileUploadFixture();
    $temporary = (string) tempnam(sys_get_temp_dir(), 'subject-file-');

    try {
        $file = $upload->handle(new UploadSubjectFileCommand(
            $subject->id(),
            $temporary,
            'apunte.pdf',
            'application/pdf',
            128
        ));

        expect($files->findById($file->id()))->not->toBeNull();
        expect($file->subjectId())->toBe($subject->id());
        expect($file->originalName())->toBe('apunte.pdf');
        expect($storage->storedPaths())->toHaveCount(1);
    } finally {
        if (is_file($temporary)) {
            unlink($temporary);
        }
    }
});

test('la subida encola la generación de Markdown en segundo plano', function (): void {
    [$subject, $files, , $upload, , $enqueuer] = subjectFileUploadFixture();
    $temporary = (string) tempnam(sys_get_temp_dir(), 'subject-file-');

    try {
        $file = $upload->handle(new UploadSubjectFileCommand(
            $subject->id(),
            $temporary,
            'apunte.txt',
            'text/plain',
            128
        ));

        expect($enqueuer->enqueued)->toBe([$file->id()]);
        expect($files->findById($file->id())->aiMarkdownStatus())->toBe('pending');
    } finally {
        if (is_file($temporary)) {
            unlink($temporary);
        }
    }
});

test('la subida de un Word guarda el PDF generado cuando hay conversor', function (): void {
    $careers = new InMemoryCareerRepository();
    $subjects = new InMemorySubjectRepository();
    $career = Career::create('Carrera');
    $careers->save($career);
    $subject = Subject::create($career->id(), 'Materia I');
    $subjects->save($subject);

    $files = new InMemorySubjectFileRepository();
    $sections = new InMemorySubjectSectionRepository();
    $storage = new FakeSubjectFileStorage();
    $enqueuer = new FakeSubjectFileMarkdownEnqueuer();
    $pdfConverter = new ConvertSubjectFileToPdfHandler(
        $files,
        $storage,
        new FakeDocumentToPdfConverter()
    );

    $upload = new UploadSubjectFileHandler(
        $subjects,
        $files,
        $sections,
        $storage,
        $enqueuer,
        null,
        $pdfConverter
    );
    $temporary = (string) tempnam(sys_get_temp_dir(), 'subject-docx-');

    try {
        $file = $upload->handle(new UploadSubjectFileCommand(
            $subject->id(),
            $temporary,
            'apunte.docx',
            SubjectFile::MIME_DOCX,
            2048
        ));

        expect($file->pdfPath())->not->toBeNull();
        expect($files->findById($file->id())->pdfPath())->toBe($file->pdfPath());
        expect($enqueuer->enqueued)->toBe([$file->id()]);
    } finally {
        if (is_file($temporary)) {
            unlink($temporary);
        }
    }
});

test('la subida sigue funcionando si el conversor de PDF falla', function (): void {
    $careers = new InMemoryCareerRepository();
    $subjects = new InMemorySubjectRepository();
    $career = Career::create('Carrera');
    $careers->save($career);
    $subject = Subject::create($career->id(), 'Materia I');
    $subjects->save($subject);

    $files = new InMemorySubjectFileRepository();
    $sections = new InMemorySubjectSectionRepository();
    $storage = new FakeSubjectFileStorage();
    $enqueuer = new FakeSubjectFileMarkdownEnqueuer();
    $pdfConverter = new ConvertSubjectFileToPdfHandler(
        $files,
        $storage,
        new FakeDocumentToPdfConverter(true, true)
    );

    $upload = new UploadSubjectFileHandler(
        $subjects,
        $files,
        $sections,
        $storage,
        $enqueuer,
        null,
        $pdfConverter
    );
    $temporary = (string) tempnam(sys_get_temp_dir(), 'subject-doc-');

    try {
        $file = $upload->handle(new UploadSubjectFileCommand(
            $subject->id(),
            $temporary,
            'apunte.doc',
            SubjectFile::MIME_DOC,
            2048
        ));

        expect($file->pdfPath())->toBeNull();
        expect($files->findById($file->id()))->not->toBeNull();
        expect($enqueuer->enqueued)->toBe([$file->id()]);
    } finally {
        if (is_file($temporary)) {
            unlink($temporary);
        }
    }
});

test('la subida de un audio no encola Markdown y queda sin estado', function (string $name, string $mime): void {
    [$subject, $files, , $upload, , $enqueuer] = subjectFileUploadFixture();
    $temporary = (string) tempnam(sys_get_temp_dir(), 'subject-audio-');

    try {
        $file = $upload->handle(new UploadSubjectFileCommand(
            $subject->id(),
            $temporary,
            $name,
            $mime,
            128
        ));

        expect($file->isAudio())->toBeTrue();
        expect($file->toArray()['isAudio'])->toBeTrue();
        expect($enqueuer->enqueued)->toBe([]);
        expect($files->findById($file->id())->aiMarkdownStatus())->toBeNull();
    } finally {
        if (is_file($temporary)) {
            unlink($temporary);
        }
    }
})->with([
    'mp3' => ['clase.mp3', 'audio/mpeg'],
    'm4a' => ['clase.m4a', 'audio/mp4'],
]);

test('un audio de 44 MB se sube aunque el cliente informe video/mp4', function (): void {
    [$subject, $files, , $upload] = subjectFileUploadFixture();
    $temporary = (string) tempnam(sys_get_temp_dir(), 'subject-audio-');
    $size = 46652022; // Tamaño real de una grabación de prueba (44,5 MB).

    try {
        $file = $upload->handle(new UploadSubjectFileCommand(
            $subject->id(),
            $temporary,
            'edi1808.m4a',
            'video/mp4',
            $size
        ));

        expect($file->sizeBytes())->toBe($size);
        expect($file->mimeType())->toBe('audio/mp4');
        expect($file->isAudio())->toBeTrue();
        expect($files->findById($file->id())->mimeType())->toBe('audio/mp4');
    } finally {
        if (is_file($temporary)) {
            unlink($temporary);
        }
    }
});

test('un archivo que no es audio sigue limitado a 10 MB', function (): void {
    [$subject, , , $upload] = subjectFileUploadFixture();
    $temporary = (string) tempnam(sys_get_temp_dir(), 'subject-file-');

    try {
        expect(function () use ($upload, $subject, $temporary): void {
            $upload->handle(new UploadSubjectFileCommand(
                $subject->id(),
                $temporary,
                'apunte.pdf',
                'application/pdf',
                SubjectFile::MAX_SIZE_BYTES + 1
            ));
        })->toThrow(InvalidArgumentException::class);
    } finally {
        if (is_file($temporary)) {
            unlink($temporary);
        }
    }
});

test('un audio de mas de 100 MB se rechaza', function (): void {
    [$subject, , , $upload] = subjectFileUploadFixture();
    $temporary = (string) tempnam(sys_get_temp_dir(), 'subject-audio-');

    try {
        expect(function () use ($upload, $subject, $temporary): void {
            $upload->handle(new UploadSubjectFileCommand(
                $subject->id(),
                $temporary,
                'clase.m4a',
                'audio/mp4',
                SubjectFile::MAX_AUDIO_SIZE_BYTES + 1
            ));
        })->toThrow(InvalidArgumentException::class);
    } finally {
        if (is_file($temporary)) {
            unlink($temporary);
        }
    }
});

test('no se encola Markdown para un audio', function (): void {
    $careers = new InMemoryCareerRepository();
    $subjects = new InMemorySubjectRepository();
    $career = Career::create('Carrera');
    $careers->save($career);
    $subject = Subject::create($career->id(), 'Materia I');
    $subjects->save($subject);

    $audio = SubjectFile::create(
        $subject->id(),
        'clase.mp3',
        'media/subjects/' . $subject->id() . '/clase.mp3',
        'audio/mpeg',
        128,
        null,
        null
    );

    $files = new InMemorySubjectFileRepository();
    $files->save($audio);
    $enqueuer = new FakeSubjectFileMarkdownEnqueuer();
    $handler = new EnqueueSubjectFileMarkdownHandler($subjects, $files, $enqueuer);

    expect(function () use ($handler, $subject, $audio): void {
        $handler->handle(new EnqueueSubjectFileMarkdownCommand($subject->id(), $audio->id()));
    })->toThrow(InvalidArgumentException::class);

    expect($enqueuer->enqueued)->toBe([]);
});

test('el caso de uso rechaza una materia inexistente', function (): void {
    [, , , $upload] = subjectFileUploadFixture();

    expect(function () use ($upload): void {
        $upload->handle(new UploadSubjectFileCommand(
            'missing-subject',
            __FILE__,
            'apunte.pdf',
            'application/pdf',
            128
        ));
    })->toThrow(SubjectNotFoundException::class);
});

test('el caso de uso borra el archivo y lo desasocia de la materia', function (): void {
    [$subject, $files, $storage, $upload, $delete] = subjectFileUploadFixture();
    $temporary = (string) tempnam(sys_get_temp_dir(), 'subject-file-');

    try {
        $file = $upload->handle(new UploadSubjectFileCommand(
            $subject->id(),
            $temporary,
            'apunte.pdf',
            'application/pdf',
            128
        ));

        $delete->handle(new DeleteSubjectFileCommand($subject->id(), $file->id()));

        expect($files->findById($file->id()))->toBeNull();
        expect($storage->deletedPaths())->toBe([$storage->storedPaths()[0]]);
    } finally {
        if (is_file($temporary)) {
            unlink($temporary);
        }
    }
});

test('no permite borrar un archivo de otra materia', function (): void {
    [$subject, , , $upload, $delete] = subjectFileUploadFixture();
    $temporary = (string) tempnam(sys_get_temp_dir(), 'subject-file-');

    try {
        $file = $upload->handle(new UploadSubjectFileCommand(
            $subject->id(),
            $temporary,
            'apunte.pdf',
            'application/pdf',
            128
        ));

        expect(function () use ($delete, $file): void {
            $delete->handle(new DeleteSubjectFileCommand('otra-materia', $file->id()));
        })->toThrow(SubjectFileNotFoundException::class);
    } finally {
        if (is_file($temporary)) {
            unlink($temporary);
        }
    }
});

test('la subida con sectionId asocia el archivo con esa sección', function (): void {
    [$subject, $files, , $upload, , , $sections] = subjectFileUploadFixture();
    $section = SubjectSection::create($subject->id(), 'Parcial 1');
    $sections->save($section);
    $temporary = (string) tempnam(sys_get_temp_dir(), 'subject-file-');

    try {
        $file = $upload->handle(new UploadSubjectFileCommand(
            $subject->id(),
            $temporary,
            'apunte-seccion.txt',
            'text/plain',
            128,
            $section->id()
        ));

        expect($sections->findById($section->id())->fileIds())->toBe([$file->id()]);
        expect($files->findById($file->id())->subjectId())->toBe($subject->id());
    } finally {
        if (is_file($temporary)) {
            unlink($temporary);
        }
    }
});

test('la subida rechaza una sección de otra materia', function (): void {
    [$subject, , , $upload, , , $sections] = subjectFileUploadFixture();
    $otherSection = SubjectSection::create('otra-materia', 'Otra sección');
    $sections->save($otherSection);

    expect(function () use ($upload, $subject, $otherSection): void {
        $upload->handle(new UploadSubjectFileCommand(
            $subject->id(),
            __FILE__,
            'apunte.txt',
            'text/plain',
            128,
            $otherSection->id()
        ));
    })->toThrow(SubjectSectionNotFoundException::class);
});
