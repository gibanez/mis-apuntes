<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Domain;

/**
 * Port used by the upload flow to request an AI Markdown summary later.
 * The implementation lives in the AI module, so Career does not depend on it.
 */
interface SubjectFileMarkdownEnqueuerInterface
{
    public function enqueue(string $subjectFileId): void;
}
