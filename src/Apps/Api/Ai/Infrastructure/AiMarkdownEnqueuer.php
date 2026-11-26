<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Ai\Infrastructure;

use Gaby\Apps\Api\Ai\Application\EnqueueFileMarkdown\EnqueueFileMarkdownCommand;
use Gaby\Apps\Api\Ai\Application\EnqueueFileMarkdown\EnqueueFileMarkdownHandler;
use Gaby\Apps\Api\Career\Domain\SubjectFileMarkdownEnqueuerInterface;

/**
 * Adapter that satisfies Career's port from the AI side. Career never knows
 * which module performs the work.
 */
final class AiMarkdownEnqueuer implements SubjectFileMarkdownEnqueuerInterface
{
    /** @var EnqueueFileMarkdownHandler */
    private $handler;

    public function __construct(EnqueueFileMarkdownHandler $handler)
    {
        $this->handler = $handler;
    }

    public function enqueue(string $subjectFileId): void
    {
        $this->handler->handle(new EnqueueFileMarkdownCommand($subjectFileId));
    }
}
