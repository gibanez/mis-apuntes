<?php

declare(strict_types=1);

use Gaby\Apps\Api\Ai\Application\EnqueueFileMarkdown\EnqueueFileMarkdownCommand;
use Gaby\Apps\Api\Ai\Application\EnqueueFileMarkdown\EnqueueFileMarkdownHandler;
use Gaby\Apps\Api\Ai\Application\GenerateFileMarkdown\GenerateFileMarkdownHandler;
use Gaby\Apps\Api\Ai\Application\ProcessAiTasks\ProcessAiTasksCommand;
use Gaby\Apps\Api\Ai\Application\ProcessAiTasks\ProcessAiTasksHandler;
use Gaby\Apps\Api\Ai\Domain\AiTask;
use Gaby\Apps\Api\Career\Domain\SubjectFile;
use Gaby\Tests\Apps\Api\Ai\Doubles\FakeFileTextExtractor;
use Gaby\Tests\Apps\Api\Ai\Doubles\FakeMarkdownConverter;
use Gaby\Tests\Apps\Api\Ai\Doubles\InMemoryAiTaskRepository;
use Gaby\Tests\Apps\Api\Career\Doubles\FakeSubjectFileStorage;
use Gaby\Tests\Apps\Api\Career\Doubles\ImmediateTransactionManager;
use Gaby\Tests\Apps\Api\Career\Doubles\InMemorySubjectFileRepository;

function makeProcessAiTasksFixture(string $reply = '# Generado por IA', bool $extractorFails = false): array
{
    $files = new InMemorySubjectFileRepository();
    $file = SubjectFile::create(
        'subject-1',
        'apunte.pdf',
        'media/subjects/subject-1/apunte.pdf',
        'application/pdf',
        1024
    );
    $files->save($file);

    $tasks = new InMemoryAiTaskRepository();
    $transactions = new ImmediateTransactionManager();

    $enqueue = new EnqueueFileMarkdownHandler($tasks, $files, $transactions);
    $generate = new GenerateFileMarkdownHandler(
        $files,
        new FakeSubjectFileStorage(),
        new FakeFileTextExtractor('Contenido del PDF.', $extractorFails),
        new FakeMarkdownConverter($reply)
    );

    return [new ProcessAiTasksHandler($tasks, $files, $generate, $transactions), $enqueue, $tasks, $files, $file];
}

it('processes a queued task and stores the Markdown on the file', function (): void {
    [$process, $enqueue, $tasks, $files, $file] = makeProcessAiTasksFixture();
    $task = $enqueue->handle(new EnqueueFileMarkdownCommand($file->id()));

    $summary = $process->handle(new ProcessAiTasksCommand(3));

    expect($summary)->toBe(['processed' => 1, 'succeeded' => 1, 'failed' => 0]);
    expect($tasks->findById($task->id())->status())->toBe(AiTask::STATUS_DONE);
    expect($files->findById($file->id())->aiMarkdown())->toBe('# Generado por IA');
    expect($files->findById($file->id())->aiMarkdownStatus())->toBe(SubjectFile::MARKDOWN_STATUS_DONE);
});

it('marks the task and the file as failed when extraction cannot read the file', function (): void {
    [$process, $enqueue, $tasks, $files, $file] = makeProcessAiTasksFixture('# Generado', true);
    $task = $enqueue->handle(new EnqueueFileMarkdownCommand($file->id()));

    $summary = $process->handle(new ProcessAiTasksCommand(3));

    expect($summary)->toBe(['processed' => 1, 'succeeded' => 0, 'failed' => 1]);
    expect($tasks->findById($task->id())->status())->toBe(AiTask::STATUS_FAILED);
    expect($tasks->findById($task->id())->lastError())->toContain('Extractor unavailable.');
    expect($files->findById($file->id())->aiMarkdownStatus())->toBe(SubjectFile::MARKDOWN_STATUS_FAILED);
});

it('does not enqueue a second task while one is already pending', function (): void {
    [, $enqueue, $tasks, , $file] = makeProcessAiTasksFixture();
    $first = $enqueue->handle(new EnqueueFileMarkdownCommand($file->id()));
    $second = $enqueue->handle(new EnqueueFileMarkdownCommand($file->id()));

    expect($second->id())->toBe($first->id());
    expect($tasks->findPending(10))->toHaveCount(1);
});

it('keeps the generated PDF path after processing the markdown task', function (): void {
    $pdfPath = 'media/subjects/subject-1/apunte.pdf';
    $files = new InMemorySubjectFileRepository();
    $file = SubjectFile::fromPersistence(
        'file-1',
        'subject-1',
        'apunte.docx',
        'media/subjects/subject-1/apunte.docx',
        SubjectFile::MIME_DOCX,
        1024,
        null,
        null,
        SubjectFile::MARKDOWN_STATUS_PENDING,
        null,
        $pdfPath
    );
    $files->save($file);

    $tasks = new InMemoryAiTaskRepository();
    $transactions = new ImmediateTransactionManager();
    $enqueue = new EnqueueFileMarkdownHandler($tasks, $files, $transactions);
    $generate = new GenerateFileMarkdownHandler(
        $files,
        new FakeSubjectFileStorage(),
        new FakeFileTextExtractor('Contenido.'),
        new FakeMarkdownConverter('# Apunte')
    );
    $process = new ProcessAiTasksHandler($tasks, $files, $generate, $transactions);

    $enqueue->handle(new EnqueueFileMarkdownCommand($file->id()));
    $process->handle(new ProcessAiTasksCommand(3));

    expect($files->findById($file->id())->pdfPath())->toBe($pdfPath);
    expect($files->findById($file->id())->aiMarkdown())->toBe('# Apunte');
});

it('retoma una tarea vieja que quedo en processing', function (): void {
    [$process, , $tasks, $files, $file] = makeProcessAiTasksFixture('# Recuperado');

    $task = AiTask::create(AiTask::TYPE_FILE_MARKDOWN, $file->id(), '2000-01-01 00:00:00');
    $task->markProcessing('2000-01-01 00:00:00');
    $tasks->save($task);

    $summary = $process->handle(new ProcessAiTasksCommand(3));

    expect($summary)->toBe(['processed' => 1, 'succeeded' => 1, 'failed' => 0]);
    expect($tasks->findById($task->id())->status())->toBe(AiTask::STATUS_DONE);
    expect($files->findById($file->id())->aiMarkdown())->toBe('# Recuperado');
});
