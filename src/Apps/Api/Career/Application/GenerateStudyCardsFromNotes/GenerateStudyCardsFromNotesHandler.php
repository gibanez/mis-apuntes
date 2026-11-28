<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Application\GenerateStudyCardsFromNotes;

use Gaby\Apps\Api\Career\Domain\Exception\SubjectNotFoundException;
use Gaby\Apps\Api\Career\Domain\StudyCard;
use Gaby\Apps\Api\Career\Domain\StudyCardRepositoryInterface;
use Gaby\Apps\Api\Career\Domain\SubjectRepositoryInterface;
use Gaby\Apps\Api\Career\Domain\SubjectSection;
use Gaby\Apps\Api\Career\Domain\SubjectSectionNote;
use Gaby\Apps\Api\Career\Domain\SubjectSectionRepositoryInterface;
use Gaby\Shared\Domain\TransactionManagerInterface;

final class GenerateStudyCardsFromNotesHandler
{
    /** @var SubjectRepositoryInterface */
    private $subjects;

    /** @var SubjectSectionRepositoryInterface */
    private $sections;

    /** @var StudyCardRepositoryInterface */
    private $cards;

    /** @var TransactionManagerInterface */
    private $transactions;

    public function __construct(
        SubjectRepositoryInterface $subjects,
        SubjectSectionRepositoryInterface $sections,
        StudyCardRepositoryInterface $cards,
        TransactionManagerInterface $transactions
    ) {
        $this->subjects = $subjects;
        $this->sections = $sections;
        $this->cards = $cards;
        $this->transactions = $transactions;
    }

    /**
     * @return StudyCard[] newly created cards
     */
    public function handle(GenerateStudyCardsFromNotesCommand $command): array
    {
        if ($this->subjects->findById($command->subjectId) === null) {
            throw SubjectNotFoundException::withId($command->subjectId);
        }

        return $this->transactions->transactional(function () use ($command): array {
            if ($command->force) {
                $this->cards->deleteAllBySubject($command->subjectId);
            }

            $now = date('Y-m-d H:i:s');
            $created = [];

            foreach ($this->sections->findAllBySubject($command->subjectId) as $section) {
                foreach ($section->notes() as $note) {
                    foreach (self::cardsForNote($section, $note) as $front => $back) {
                        if ($this->cards->existsForNote($note->id(), (string) $front)) {
                            continue;
                        }

                        $card = StudyCard::create(
                            $command->subjectId,
                            $section->id(),
                            $note->id(),
                            (string) $front,
                            (string) $back,
                            $now
                        );
                        $this->cards->save($card);
                        $created[] = $card;
                    }
                }
            }

            return $created;
        });
    }

    /**
     * Turns a note into question/answer pairs. A titled note becomes
     * "¿Qué dice <title>?" → content; untitled notes split into paragraphs and
     * use the first line as the question when it ends with '?'.
     *
     * @return array<string, string>
     */
    private static function cardsForNote(SubjectSection $section, SubjectSectionNote $note): array
    {
        $content = trim($note->content());
        $title = trim((string) $note->title());

        if ($title !== '') {
            return ['¿Qué dice "' . $title . '" en ' . $section->title() . '?' => $content];
        }

        $paragraphs = preg_split('/\n\s*\n/', $content) ?: [];
        $cards = [];

        foreach ($paragraphs as $paragraph) {
            $paragraph = trim($paragraph);

            if ($paragraph === '') {
                continue;
            }

            $lines = preg_split('/\R/', $paragraph) ?: [];
            $first = trim((string) $lines[0]);

            if (count($lines) > 1 && strpos($first, '?') !== false) {
                $front = $first;
                $back = trim(implode("\n", array_slice($lines, 1)));
            } else {
                $front = self::shortFront($section, $paragraph);
                $back = $paragraph;
            }

            if ($back === '') {
                continue;
            }

            $cards[$front] = $back;
        }

        return $cards;
    }

    private static function shortFront(SubjectSection $section, string $paragraph): string
    {
        $firstLine = trim((string) (preg_split('/\R/', $paragraph) ?: [''])[0]);
        $firstLine = preg_replace('/^[#*\-\d.)\s]+/u', '', $firstLine) ?: $firstLine;
        $firstLine = mb_substr(trim($firstLine), 0, 120);

        if ($firstLine === '') {
            $firstLine = 'Apunte de ' . $section->title();
        }

        return '¿Qué recordar de "' . $firstLine . '"?';
    }
}
