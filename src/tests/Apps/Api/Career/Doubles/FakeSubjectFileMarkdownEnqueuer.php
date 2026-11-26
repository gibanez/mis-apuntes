<?php

declare(strict_types=1);

namespace Gaby\Tests\Apps\Api\Career\Doubles;

use Gaby\Apps\Api\Career\Domain\SubjectFileMarkdownEnqueuerInterface;

final class FakeSubjectFileMarkdownEnqueuer implements SubjectFileMarkdownEnqueuerInterface
{
    /** @var string[] */
    public $enqueued = [];

    public function enqueue(string $subjectFileId): void
    {
        $this->enqueued[] = $subjectFileId;
    }
}
