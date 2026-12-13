<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Application\UpdateSubjectFileMarkdown;

final class UpdateSubjectFileMarkdownCommand
{
    /** @var string */
    public $subjectId;

    /** @var string */
    public $fileId;

    /** @var string */
    public $markdown;

    public function __construct(string $subjectId, string $fileId, string $markdown)
    {
        $this->subjectId = $subjectId;
        $this->fileId = $fileId;
        $this->markdown = $markdown;
    }
}
