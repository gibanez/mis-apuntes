<?php

declare(strict_types=1);

use Gaby\Apps\Api\Career\Application\ConvertSubjectFileToPdf\ConvertSubjectFileToPdfCommand;
use Gaby\Apps\Api\Career\Application\ConvertSubjectFileToPdf\ConvertSubjectFileToPdfHandler;
use Gaby\Apps\Api\Career\Domain\Exception\SubjectFileNotFoundException;
use Gaby\Apps\Api\Career\Domain\SubjectFile;
use Gaby\Tests\Apps\Api\Career\Doubles\FakeDocumentToPdfConverter;
use Gaby\Tests\Apps\Api\Career\Doubles\FakeSubjectFileStorage;
use Gaby\Tests\Apps\Api\Career\Doubles\InMemorySubjectFileRepository;

/**
 * @return array{0: InMemorySubjectFileRepository, 1: FakeSubjectFileStorage, 2: FakeDocumentToPdfConverter, 3: ConvertSubjectFileToPdfHandler}
 */
function conversionFixture(bool $enabled = true, bool $fail = false): array
{
    $files = new InMemorySubjectFileRepository();
    $storage = new FakeSubjectFileStorage();
    $converter = new FakeDocumentToPdfConverter($enabled, $fail);

    return [$files, $storage, $converter, new ConvertSubjectFileToPdfHandler($files, $storage, $converter)];
}

test('convierte un docx, guarda el PDF y borra el temporal', function (): void {
    [$files, $storage, $converter, $handler] = conversionFixture();
    $file = SubjectFile::create(
        '11111111-1111-1111-1111-111111111111',
        'apunte.docx',
        'media/subjects/11111111-1111-1111-1111-111111111111/apunte.docx',
        SubjectFile::MIME_DOCX,
        2048
    );
    $files->save($file);

    $converted = $handler->handle(new ConvertSubjectFileToPdfCommand($file->id()));

    expect($converted)->not->toBeNull();
    expect($converted->pdfPath())->not->toBeNull();
    expect($converted->pdfPath())->toBe($files->findById($file->id())->pdfPath());
    expect($converted->toArray()['pdfUrl'])->toContain('/pdf');
    expect($storage->storedPaths())->toHaveCount(1);
    expect($converter->createdPaths())->toHaveCount(1);
    expect(is_file($converter->createdPaths()[0]))->toBeFalse();
});

test('no vuelve a convertir si el PDF ya existe', function (): void {
    [$files, $storage, $converter, $handler] = conversionFixture();
    $file = SubjectFile::create(
        '22222222-2222-2222-2222-222222222222',
        'apunte.doc',
        'media/subjects/22222222-2222-2222-2222-222222222222/apunte.doc',
        SubjectFile::MIME_DOC,
        2048
    );
    $files->save($file);

    $first = $handler->handle(new ConvertSubjectFileToPdfCommand($file->id()));
    $second = $handler->handle(new ConvertSubjectFileToPdfCommand($file->id()));

    expect($second->pdfPath())->toBe($first->pdfPath());
    expect($converter->convertedMimes)->toHaveCount(1);
    expect($storage->storedPaths())->toHaveCount(1);
});

test('un tipo sin conversor devuelve null y no guarda nada', function (): void {
    [$files, $storage, $converter, $handler] = conversionFixture();
    $file = SubjectFile::create(
        '33333333-3333-3333-3333-333333333333',
        'apunte.pdf',
        'media/subjects/33333333-3333-3333-3333-333333333333/apunte.pdf',
        'application/pdf',
        2048
    );
    $files->save($file);

    expect($handler->handle(new ConvertSubjectFileToPdfCommand($file->id())))->toBeNull();
    expect($converter->convertedMimes)->toBe([]);
    expect($storage->storedPaths())->toBe([]);
});

test('falla si el archivo no existe', function (): void {
    [, , , $handler] = conversionFixture();

    expect(fn () => $handler->handle(new ConvertSubjectFileToPdfCommand('missing')))
        ->toThrow(SubjectFileNotFoundException::class);
});

test('propaga el error del conversor', function (): void {
    [$files, , , $handler] = conversionFixture(true, true);
    $file = SubjectFile::create(
        '44444444-4444-4444-4444-444444444444',
        'apunte.doc',
        'media/subjects/44444444-4444-4444-4444-444444444444/apunte.doc',
        SubjectFile::MIME_DOC,
        2048
    );
    $files->save($file);

    expect(fn () => $handler->handle(new ConvertSubjectFileToPdfCommand($file->id())))
        ->toThrow(Gaby\Apps\Api\Career\Domain\Exception\DocumentConversionException::class);
});
