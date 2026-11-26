<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Ai\Application\EnqueueFileMarkdown;

use Gaby\Apps\Api\Ai\Domain\AiTask;
use Gaby\Apps\Api\Ai\Domain\AiTaskRepositoryInterface;
use Gaby\Apps\Api\Career\Domain\Exception\SubjectFileNotFoundException;
use Gaby\Apps\Api\Career\Domain\SubjectFile;
use Gaby\Apps\Api\Career\Domain\SubjectFileRepositoryInterface;
use Gaby\Shared\Domain\TransactionManagerInterface;

/**
 * Creates one Markdown task per file and marks the file as queued. An already
 * queued or processing task is reused so double uploads/retries do not spawn
 * duplicate work.
 */
final class EnqueueFileMarkdownHandler
{
    /** @var AiTaskRepositoryInterface */
    private $tasks;

    /** @var SubjectFileRepositoryInterface */
    private $files;

    /** @var TransactionManagerInterface */
    private $transactions;

    public function __construct(
        AiTaskRepositoryInterface $tasks,
        SubjectFileRepositoryInterface $files,
        TransactionManagerInterface $transactions
    ) {
        $this->tasks = $tasks;
        $this->files = $files;
        $this->transactions = $transactions;
    }

    public function handle(EnqueueFileMarkdownCommand $command): AiTask
    {
        return $this->transactions->transactional(function () use ($command): AiTask {
            $file = $this->files->findById($command->fileId);

            if ($file === null) {
                throw SubjectFileNotFoundException::withId($command->fileId);
            }

            $latest = $this->tasks->findLatestBySubjectFile($file->id());

            if ($latest !== null && in_array($latest->status(), [
                AiTask::STATUS_PENDING,
                AiTask::STATUS_PROCESSING,
            ], true)) {
                return $latest;
            }

            $task = AiTask::create(AiTask::TYPE_FILE_MARKDOWN, $file->id(), date('Y-m-d H:i:s'));
            $this->tasks->save($task);
            $this->files->save($file->withAiMarkdownState(
                $file->aiMarkdown(),
                SubjectFile::MARKDOWN_STATUS_PENDING,
                null
            ));

            return $task;
        });
    }
}
