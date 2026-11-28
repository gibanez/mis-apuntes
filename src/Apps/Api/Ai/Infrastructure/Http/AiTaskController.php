<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Ai\Infrastructure\Http;

use Gaby\Apps\Api\Ai\Application\EnqueueFileMarkdown\EnqueueFileMarkdownCommand;
use Gaby\Apps\Api\Ai\Application\EnqueueFileMarkdown\EnqueueFileMarkdownHandler;
use Gaby\Apps\Api\Ai\Application\ProcessAiTasks\ProcessAiTasksCommand;
use Gaby\Apps\Api\Ai\Application\ProcessAiTasks\ProcessAiTasksHandler;
use Gaby\Apps\Api\Ai\Domain\AiTaskRepositoryInterface;
use Gaby\Apps\Api\Career\Domain\Exception\SubjectFileNotFoundException;
use Gaby\Apps\Api\Career\Domain\SubjectFileRepositoryInterface;
use Gaby\Shared\Http\JsonResponseTrait;
use Gaby\Shared\Http\RequestInputTrait;
use InvalidArgumentException;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class AiTaskController
{
    use JsonResponseTrait;
    use RequestInputTrait;

    /** @var ProcessAiTasksHandler */
    private $process;

    /** @var EnqueueFileMarkdownHandler */
    private $enqueue;

    /** @var AiTaskRepositoryInterface */
    private $tasks;

    /** @var SubjectFileRepositoryInterface */
    private $files;

    public function __construct(
        ProcessAiTasksHandler $process,
        EnqueueFileMarkdownHandler $enqueue,
        AiTaskRepositoryInterface $tasks,
        SubjectFileRepositoryInterface $files
    ) {
        $this->process = $process;
        $this->enqueue = $enqueue;
        $this->tasks = $tasks;
        $this->files = $files;
    }

    /**
     * Processes a small batch. Safe to call repeatedly; tasks are claimed with
     * a conditional UPDATE so two workers never run the same task.
     */
    public function process(Request $request, Response $response): Response
    {
        try {
            $body = $request->getParsedBody();
            $data = is_array($body) ? $body : [];
            $data = array_merge($request->getQueryParams(), $data);

            $limit = $this->optionalInt($data, 'limit', 1);
            $limit = $limit === null || $limit > 20 ? 3 : $limit;

            return $this->json($response, $this->process->handle(new ProcessAiTasksCommand(
                $limit,
                $this->userId($request)
            )));
        } catch (InvalidArgumentException $error) {
            return $this->json($response, ['error' => $error->getMessage()], 422);
        }
    }

    public function list(Request $request, Response $response): Response
    {
        $limit = (int) ($request->getQueryParams()['limit'] ?? 20);
        $limit = max(1, min(100, $limit));

        return $this->json($response, [
            'tasks' => array_map(function ($task): array {
                return $task->toArray();
            }, $this->tasks->findRecent($limit, $this->userId($request))),
        ]);
    }

    public function retry(Request $request, Response $response): Response
    {
        try {
            $body = $request->getParsedBody();
            $data = is_array($body) ? $body : [];

            $fileId = $this->requireString($data, 'fileId');

            if ($this->files->findByIdForUser($fileId, $this->userId($request)) === null) {
                throw SubjectFileNotFoundException::withId($fileId);
            }

            $task = $this->enqueue->handle(new EnqueueFileMarkdownCommand($fileId));
        } catch (InvalidArgumentException $error) {
            return $this->json($response, ['error' => $error->getMessage()], 422);
        } catch (SubjectFileNotFoundException $error) {
            return $this->json($response, ['error' => $error->getMessage()], 404);
        }

        return $this->json($response, ['task' => $task->toArray()], 202);
    }

    private function userId(Request $request): string
    {
        return (string) $request->getAttribute('userId');
    }
}
