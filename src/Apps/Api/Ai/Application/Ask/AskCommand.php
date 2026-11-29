<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Ai\Application\Ask;

/**
 * A question for the assistant. A null subjectId means a general question;
 * when present, the handler adds all that subject's notes and file Markdown
 * as context. An optional sectionId marks the section the student is viewing.
 * History holds recent user/assistant turns so follow-up questions make sense.
 */
final class AskCommand
{
    /** @var string|null */
    public $subjectId;

    /** @var string */
    public $question;

    /** @var string|null */
    public $sectionId;

    /** @var array<int, array<string, string>> */
    public $history;

    /**
     * @param array<int, array<string, string>> $history
     */
    public function __construct(
        ?string $subjectId,
        string $question,
        ?string $sectionId = null,
        array $history = []
    ) {
        $this->subjectId = $subjectId;
        $this->question = $question;
        $this->sectionId = $sectionId;
        $this->history = $history;
    }
}
