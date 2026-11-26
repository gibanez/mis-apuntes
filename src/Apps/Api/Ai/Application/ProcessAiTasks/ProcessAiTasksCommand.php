<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Ai\Application\ProcessAiTasks;

final class ProcessAiTasksCommand
{
    /** @var int */
    public $limit;

    public function __construct(int $limit = 3)
    {
        $this->limit = $limit;
    }
}
