<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Application\ListStudyCards;

use Gaby\Apps\Api\Career\Domain\Exception\SubjectNotFoundException;
use Gaby\Apps\Api\Career\Domain\StudyCard;
use Gaby\Apps\Api\Career\Domain\StudyCardRepositoryInterface;
use Gaby\Apps\Api\Career\Domain\SubjectRepositoryInterface;

final class ListStudyCardsHandler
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

    /**
     * @return StudyCard[]
     */
    public function handle(ListStudyCardsQuery $query): array
    {
        if ($this->subjects->findById($query->subjectId) === null) {
            throw SubjectNotFoundException::withId($query->subjectId);
        }

        return $this->cards->findAllBySubject($query->subjectId);
    }
}
