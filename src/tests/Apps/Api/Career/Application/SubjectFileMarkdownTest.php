<?php

declare(strict_types=1);

use Gaby\Apps\Api\Career\Application\UpdateSubjectFileMarkdown\UpdateSubjectFileMarkdownCommand;
use Gaby\Apps\Api\Career\Application\UpdateSubjectFileMarkdown\UpdateSubjectFileMarkdownHandler;
use Gaby\Apps\Api\Career\Domain\Exception\SubjectFileNotFoundException;
use Gaby\Apps\Api\Career\Domain\SubjectFile;
use Gaby\Tests\Apps\Api\Career\Doubles\InMemorySubjectFileRepository;

function subjectFileMarkdownFixture(string $subjectId = 'subject-1'): array
{
    $audio = SubjectFile::create(
        $subjectId,
        'clase.m4a',
        'media/subjects/' . $subjectId . '/clase.m4a',
        'audio/mp4',
        128,
        null,
        SubjectFile::MARKDOWN_STATUS_DONE
    );

    $files = new InMemorySubjectFileRepository();
    $files->save($audio);

    return [$audio, $files, new UpdateSubjectFileMarkdownHandler($files)];
}

test('guarda el Markdown corregido y deja la transcripción lista', function (): void {
    [$audio, $files, $handler] = subjectFileMarkdownFixture();

    $updated = $handler->handle(new UpdateSubjectFileMarkdownCommand(
        $audio->subjectId(),
        $audio->id(),
        "# Clase del 12/12\n\nSe puede usar con garrafa."
    ));

    expect($updated->aiMarkdown())->toBe("# Clase del 12/12\n\nSe puede usar con garrafa.");
    expect($updated->aiMarkdownStatus())->toBe(SubjectFile::MARKDOWN_STATUS_DONE);
    expect($updated->aiMarkdownError())->toBeNull();
    expect($files->findById($audio->id())->aiMarkdown())->toBe($updated->aiMarkdown());
    expect($files->findById($audio->id())->aiMarkdownStatus())->toBe(SubjectFile::MARKDOWN_STATUS_DONE);
});

test('limpia el error anterior al guardar una transcripción corregida', function (): void {
    $audio = SubjectFile::create(
        'subject-1',
        'clase.mp3',
        'media/subjects/subject-1/clase.mp3',
        'audio/mpeg',
        128,
        null,
        SubjectFile::MARKDOWN_STATUS_FAILED
    )->withAiMarkdownState(null, SubjectFile::MARKDOWN_STATUS_FAILED, 'Transcription: boom');

    $files = new InMemorySubjectFileRepository();
    $files->save($audio);
    $handler = new UpdateSubjectFileMarkdownHandler($files);

    $updated = $handler->handle(new UpdateSubjectFileMarkdownCommand('subject-1', $audio->id(), 'Texto corregido.'));

    expect($updated->aiMarkdownStatus())->toBe(SubjectFile::MARKDOWN_STATUS_DONE);
    expect($updated->aiMarkdownError())->toBeNull();
});

test('rechaza un archivo que no pertenece a la materia', function (): void {
    [$audio, , $handler] = subjectFileMarkdownFixture();

    expect(function () use ($handler, $audio): void {
        $handler->handle(new UpdateSubjectFileMarkdownCommand('otra-materia', $audio->id(), 'Texto'));
    })->toThrow(SubjectFileNotFoundException::class);
});

test('rechaza un archivo inexistente', function (): void {
    [, , $handler] = subjectFileMarkdownFixture();

    expect(function () use ($handler): void {
        $handler->handle(new UpdateSubjectFileMarkdownCommand('subject-1', 'missing-file', 'Texto'));
    })->toThrow(SubjectFileNotFoundException::class);
});

test('rechaza un Markdown vacío', function (): void {
    [$audio, , $handler] = subjectFileMarkdownFixture();

    expect(function () use ($handler, $audio): void {
        $handler->handle(new UpdateSubjectFileMarkdownCommand($audio->subjectId(), $audio->id(), "  \n  "));
    })->toThrow(InvalidArgumentException::class);
});
