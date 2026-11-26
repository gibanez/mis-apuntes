<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Ai\Application\EnqueueFileMarkdown;

final class EnqueueFileMarkdownCommand
{
    /** @var string */
    public $fileId;

    public function __construct(string $fileId)
    {
        $this->fileId = $fileId;
    }
}
