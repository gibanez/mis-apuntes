<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Application\ReviewStudyCard;

use Gaby\Apps\Api\Career\Domain\Exception\StudyCardNotFoundException;
use Gaby\Apps\Api\Career\Domain\Exception\SubjectNotFoundException;
use Gaby\Apps\Api\Career\Domain\StudyCard;
use Gaby\Apps\Api\Career\Domain\StudyCardRepositoryInterface;
use Gaby\Apps\Api\Career\Domain\StudyCardSchedule;
use Gaby\Apps\Api\Career\Domain\SubjectRepositoryInterface;

final class ReviewStudyCardHandler
{
    /** @var SubjectRepositoryInterface */
    private $subjects;

    /** @var StudyCardRepositoryInterface */
    private $cards;

    public function __construct(
        SubjectRepositoryInterface $subjects,
        StudyCardRepositoryInterface $cards
    ) {
        $this->subjects = $subjects;
        $this->cards = $cards;
    }

    public function handle(ReviewStudyCardCommand $command): StudyCard
    {
        if ($this->subjects->findById($command->subjectId) === null) {
            throw SubjectNotFoundException::withId($command->subjectId);
        }

        $card = $this->cards->findById($command->cardId);

        if ($card === null || !$card->belongsToSubject($command->subjectId)) {
            throw StudyCardNotFoundException::withIdForSubject($command->cardId, $command->subjectId);
        }

        $schedule = StudyCardSchedule::review(
            $command->remembered,
            $card->repetitions(),
            $card->intervalDays(),
            date('Y-m-d H:i:s')
        );
        $card->applyReview($schedule);
        $this->cards->save($card);

        return $card;
    }
}
