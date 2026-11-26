<?php

declare(strict_types=1);

use Gaby\Apps\Api\Ai\Application\GenerateFileMarkdown\GenerateFileMarkdownCommand;
use Gaby\Apps\Api\Ai\Application\GenerateFileMarkdown\GenerateFileMarkdownHandler;
use Gaby\Apps\Api\Ai\Domain\Exception\FileTextExtractionException;
use Gaby\Apps\Api\Career\Domain\SubjectFile;
use Gaby\Tests\Apps\Api\Ai\Doubles\FakeFileTextExtractor;
use Gaby\Tests\Apps\Api\Ai\Doubles\FakeMarkdownConverter;
use Gaby\Tests\Apps\Api\Career\Doubles\FakeSubjectFileStorage;
use Gaby\Tests\Apps\Api\Career\Doubles\InMemorySubjectFileRepository;

function makeMarkdownGeneratorFixture(string $reply = '# Apunte', bool $extractorFails = false): array
{
    $files = new InMemorySubjectFileRepository();
    $file = SubjectFile::create(
        'subject-1',
        'apunte.txt',
        'media/subjects/subject-1/apunte.txt',
        'text/plain',
        512
    );
    $files->save($file);

    $extractor = new FakeFileTextExtractor('Contenido del archivo para estudiar.', $extractorFails);
    $converter = new FakeMarkdownConverter($reply);

    return [
        new GenerateFileMarkdownHandler(
            $files,
            new FakeSubjectFileStorage(),
            $extractor,
            $converter
        ),
        $converter,
        $file,
    ];
}

it('converts the extracted text with the deterministic converter', function (): void {
    [$handler, $converter, $file] = makeMarkdownGeneratorFixture();

    $markdown = $handler->handle(new GenerateFileMarkdownCommand($file->id()));

    expect($markdown)->toBe('# Apunte');
    expect($converter->text)->toContain('Contenido del archivo para estudiar.');
    expect($converter->filename)->toBe('apunte.txt');
});

it('propagates extraction errors so the task can be marked as failed', function (): void {
    [$handler, , $file] = makeMarkdownGeneratorFixture('# Apunte', true);

    expect(fn () => $handler->handle(new GenerateFileMarkdownCommand($file->id())))
        ->toThrow(FileTextExtractionException::class);
});

it('fails when the file does not exist', function (): void {
    [$handler] = makeMarkdownGeneratorFixture();

    expect(fn () => $handler->handle(new GenerateFileMarkdownCommand('missing-file')))
        ->toThrow(Gaby\Apps\Api\Career\Domain\Exception\SubjectFileNotFoundException::class);
});
