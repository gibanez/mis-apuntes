<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Ai\Application\ProcessAiTasks;

use Gaby\Apps\Api\Ai\Application\GenerateFileMarkdown\GenerateFileMarkdownCommand;
use Gaby\Apps\Api\Ai\Application\GenerateFileMarkdown\GenerateFileMarkdownHandler;
use Gaby\Apps\Api\Ai\Domain\AiTask;
use Gaby\Apps\Api\Ai\Domain\AiTaskRepositoryInterface;
use Gaby\Apps\Api\Career\Application\ConvertSubjectFileToPdf\ConvertSubjectFileToPdfCommand;
use Gaby\Apps\Api\Career\Application\ConvertSubjectFileToPdf\ConvertSubjectFileToPdfHandler;
use Gaby\Apps\Api\Career\Domain\SubjectFile;
use Gaby\Apps\Api\Career\Domain\SubjectFileRepositoryInterface;
use Gaby\Shared\Config\Env;
use Gaby\Shared\Domain\TransactionManagerInterface;
use Throwable;

/**
 * Claims pending tasks one by one and runs the Markdown generator outside the
 * transaction (the AI call is slow). Each claim and each result are committed
 * separately so the file status is visible while the queue is running.
 */
final class ProcessAiTasksHandler
{
    /** @var AiTaskRepositoryInterface */
    private $tasks;

    /** @var SubjectFileRepositoryInterface */
    private $files;

    /** @var GenerateFileMarkdownHandler */
    private $generate;

    /** @var TransactionManagerInterface */
    private $transactions;

    /** @var ConvertSubjectFileToPdfHandler|null */
    private $pdfConverter;

    public function __construct(
        AiTaskRepositoryInterface $tasks,
        SubjectFileRepositoryInterface $files,
        GenerateFileMarkdownHandler $generate,
        TransactionManagerInterface $transactions,
        ?ConvertSubjectFileToPdfHandler $pdfConverter = null
    ) {
        $this->tasks = $tasks;
        $this->files = $files;
        $this->generate = $generate;
        $this->transactions = $transactions;
        $this->pdfConverter = $pdfConverter;
    }

    /**
     * @return array<string, int>
     */
    public function handle(ProcessAiTasksCommand $command): array
    {
        // Transcribing a full class recording with whisper on CPU can take
        // minutes; the default 30 s PHP limit would kill the request.
        if (function_exists('set_time_limit')) {
            @set_time_limit(0);
        }

        $staleMinutes = max(1, (int) Env::get('AI_TASK_STALE_MINUTES', '60'));
        $staleBefore = date('Y-m-d H:i:s', time() - $staleMinutes * 60);
        // A task left in processing by a timed-out worker is queued again.
        $this->tasks->reclaimStale($staleBefore, date('Y-m-d H:i:s'));

        $summary = ['processed' => 0, 'succeeded' => 0, 'failed' => 0];

        foreach ($this->tasks->findPending($command->limit, $command->userId) as $task) {
            if ($task->type() !== AiTask::TYPE_FILE_MARKDOWN) {
                continue;
            }

            $now = date('Y-m-d H:i:s');
            $task->markProcessing($now);

            if (!$this->tasks->claim($task, $now)) {
                // Another worker claimed it in the meantime.
                continue;
            }

            $summary['processed']++;
            $file = $this->files->findById($task->subjectFileId());

            if ($file !== null) {
                $this->files->save($file->withAiMarkdownState(
                    $file->aiMarkdown(),
                    SubjectFile::MARKDOWN_STATUS_PROCESSING,
                    null
                ));
            }

            try {
                // A Word file uploaded before the converter was configured can
                // still get its PDF here; failures fall back to the extractor.
                if ($file !== null
                    && $this->pdfConverter !== null
                    && SubjectFile::isWordMime($file->mimeType())
                    && $file->pdfPath() === null
                ) {
                    try {
                        $this->pdfConverter->handle(new ConvertSubjectFileToPdfCommand($file->id()));
                    } catch (Throwable $conversionError) {
                        // docx can still be read with ZipArchive.
                    }
                }

                $markdown = $this->generate->handle(new GenerateFileMarkdownCommand($task->subjectFileId()));
                // Reload: the converter may have just persisted pdf_path.
                $file = $this->files->findById($task->subjectFileId());
                $this->finish($task, $file, $markdown, null, $now);
                $summary['succeeded']++;
            } catch (Throwable $error) {
                $message = $this->shortError($error->getMessage());
                $file = $this->files->findById($task->subjectFileId());
                $this->finish($task, $file, $file === null ? null : $file->aiMarkdown(), $message, $now);
                $summary['failed']++;
            }
        }

        return $summary;
    }

    private function finish(AiTask $task, ?SubjectFile $file, ?string $markdown, ?string $error, string $now): void
    {
        $this->transactions->transactional(function () use ($task, $file, $markdown, $error, $now): void {
            if ($error === null) {
                $task->markDone($now);
            } else {
                $task->markFailed($error, $now);
            }

            $this->tasks->save($task);

            if ($file === null) {
                return;
            }

            $status = $error === null
                ? SubjectFile::MARKDOWN_STATUS_DONE
                : SubjectFile::MARKDOWN_STATUS_FAILED;

            $this->files->save($file->withAiMarkdownState($markdown, $status, $error));
        });
    }

    private function shortError(string $message): string
    {
        if (function_exists('mb_substr')) {
            return mb_substr($message, 0, 500);
        }

        return substr($message, 0, 500);
    }
}
