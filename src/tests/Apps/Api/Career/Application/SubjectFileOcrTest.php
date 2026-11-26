<?php

declare(strict_types=1);

use Gaby\Apps\Api\Career\Application\ExtractSubjectFileOcr\ExtractSubjectFileOcrCommand;
use Gaby\Apps\Api\Career\Application\ExtractSubjectFileOcr\ExtractSubjectFileOcrHandler;
use Gaby\Apps\Api\Career\Application\UploadSubjectFile\UploadSubjectFileCommand;
use Gaby\Apps\Api\Career\Application\UploadSubjectFile\UploadSubjectFileHandler;
use Gaby\Apps\Api\Career\Domain\Career;
use Gaby\Apps\Api\Career\Domain\Exception\OcrExtractionException;
use Gaby\Apps\Api\Career\Domain\Exception\SubjectFileNotFoundException;
use Gaby\Apps\Api\Career\Domain\Subject;
use Gaby\Apps\Api\Career\Domain\SubjectFile;
use Gaby\Tests\Apps\Api\Career\Doubles\FakeOcrTextExtractor;
use Gaby\Tests\Apps\Api\Career\Doubles\FakeSubjectFileMarkdownEnqueuer;
use Gaby\Tests\Apps\Api\Career\Doubles\FakeSubjectFileStorage;
use Gaby\Tests\Apps\Api\Career\Doubles\InMemoryCareerRepository;
use Gaby\Tests\Apps\Api\Career\Doubles\InMemorySubjectFileRepository;
use Gaby\Tests\Apps\Api\Career\Doubles\InMemorySubjectRepository;
use Gaby\Tests\Apps\Api\Career\Doubles\InMemorySubjectSectionRepository;

function subjectFileOcrFixture(bool $fail = false): array
{
    $careers = new InMemoryCareerRepository();
    $subjects = new InMemorySubjectRepository();
    $career = Career::create('Carrera');
    $careers->save($career);
    $subject = Subject::create($career->id(), 'Materia I');
    $subjects->save($subject);

    $files = new InMemorySubjectFileRepository();
    $storage = new FakeSubjectFileStorage();
    $ocr = new FakeOcrTextExtractor('Hola desde OCR', $fail);

    return [
        $subject,
        $files,
        $storage,
        $ocr,
        new UploadSubjectFileHandler(
            $subjects,
            $files,
            new InMemorySubjectSectionRepository(),
            $storage,
            new FakeSubjectFileMarkdownEnqueuer(),
            $ocr
        ),
        new ExtractSubjectFileOcrHandler($files, $storage, $ocr),
    ];
}

test('la subida de una imagen guarda el texto del OCR', function (): void {
    [$subject, $files, , $ocr, $upload] = subjectFileOcrFixture();
    $temporary = (string) tempnam(sys_get_temp_dir(), 'subject-ocr-');

    try {
        $file = $upload->handle(new UploadSubjectFileCommand(
            $subject->id(),
            $temporary,
            'apunte.png',
            'image/png',
            128
        ));

        expect($file->ocrText())->toBe('Hola desde OCR');
        expect($files->findById($file->id())->ocrText())->toBe('Hola desde OCR');
        expect($ocr->extractedPaths())->toHaveCount(1);
    } finally {
        if (is_file($temporary)) {
            unlink($temporary);
        }
    }
});

test('la subida de un PDF no intenta hacer OCR', function (): void {
    [$subject, , , $ocr, $upload] = subjectFileOcrFixture();
    $temporary = (string) tempnam(sys_get_temp_dir(), 'subject-ocr-');

    try {
        $file = $upload->handle(new UploadSubjectFileCommand(
            $subject->id(),
            $temporary,
            'apunte.pdf',
            'application/pdf',
            128
        ));

        expect($file->ocrText())->toBeNull();
        expect($ocr->extractedPaths())->toHaveCount(0);
    } finally {
        if (is_file($temporary)) {
            unlink($temporary);
        }
    }
});

test('el OCR fallido no impide subir la imagen', function (): void {
    [$subject, , , , $upload] = subjectFileOcrFixture(true);
    $temporary = (string) tempnam(sys_get_temp_dir(), 'subject-ocr-');

    try {
        $file = $upload->handle(new UploadSubjectFileCommand(
            $subject->id(),
            $temporary,
            'apunte.png',
            'image/png',
            128
        ));

        expect($file->ocrText())->toBeNull();
    } finally {
        if (is_file($temporary)) {
            unlink($temporary);
        }
    }
});

test('el caso de uso vuelve a extraer y persiste el texto', function (): void {
    [$subject, $files, , , , $extract] = subjectFileOcrFixture();
    $file = SubjectFile::create($subject->id(), 'apunte.png', 'media/x/apunte.png', 'image/png', 128);
    $files->save($file);

    $updated = $extract->handle(new ExtractSubjectFileOcrCommand($subject->id(), $file->id()));

    expect($updated->ocrText())->toBe('Hola desde OCR');
    expect($files->findById($file->id())->ocrText())->toBe('Hola desde OCR');
});

test('no se puede extraer OCR de un archivo de otra materia', function (): void {
    [, $files, , , , $extract] = subjectFileOcrFixture();
    $file = SubjectFile::create('otra-materia', 'apunte.png', 'media/x/apunte.png', 'image/png', 128);
    $files->save($file);

    expect(function () use ($extract, $file): void {
        $extract->handle(new ExtractSubjectFileOcrCommand('mi-materia', $file->id()));
    })->toThrow(SubjectFileNotFoundException::class);
});

test('el OCR rechaza tipos que no son imágenes', function (): void {
    [$subject, $files, , , , $extract] = subjectFileOcrFixture();
    $file = SubjectFile::create($subject->id(), 'apunte.pdf', 'media/x/apunte.pdf', 'application/pdf', 128);
    $files->save($file);

    expect(function () use ($extract, $subject, $file): void {
        $extract->handle(new ExtractSubjectFileOcrCommand($subject->id(), $file->id()));
    })->toThrow(OcrExtractionException::class);
});

test('el OCR fallido se traduce a una excepción de dominio', function (): void {
    [$subject, $files, , , , $extract] = subjectFileOcrFixture(true);
    $file = SubjectFile::create($subject->id(), 'apunte.png', 'media/x/apunte.png', 'image/png', 128);
    $files->save($file);

    expect(function () use ($extract, $subject, $file): void {
        $extract->handle(new ExtractSubjectFileOcrCommand($subject->id(), $file->id()));
    })->toThrow(OcrExtractionException::class);
});
