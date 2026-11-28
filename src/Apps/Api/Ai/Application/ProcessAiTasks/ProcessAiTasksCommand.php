<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Ai\Application\ProcessAiTasks;

final class ProcessAiTasksCommand
{
    /** @var int */
    public $limit;

    /** @var string|null */
    public $userId;

    public function __construct(int $limit = 3, ?string $userId = null)
    {
        $this->limit = $limit;
        $this->userId = $userId;
    }
}
