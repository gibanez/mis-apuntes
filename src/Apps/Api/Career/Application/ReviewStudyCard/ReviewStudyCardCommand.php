<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Application\ReviewStudyCard;

final class ReviewStudyCardCommand
{
    /** @var string */
    public $subjectId;

    /** @var string */
    public $cardId;

    /** @var bool */
    public $remembered;

    public function __construct(string $subjectId, string $cardId, bool $remembered)
    {
        $this->subjectId = $subjectId;
        $this->cardId = $cardId;
        $this->remembered = $remembered;
    }
}
