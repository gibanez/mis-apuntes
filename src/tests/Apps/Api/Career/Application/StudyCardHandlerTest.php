<?php

declare(strict_types=1);

use Gaby\Apps\Api\Career\Application\GenerateStudyCardsFromNotes\GenerateStudyCardsFromNotesCommand;
use Gaby\Apps\Api\Career\Application\GenerateStudyCardsFromNotes\GenerateStudyCardsFromNotesHandler;
use Gaby\Apps\Api\Career\Application\ListStudyCards\ListStudyCardsHandler;
use Gaby\Apps\Api\Career\Application\ListStudyCards\ListStudyCardsQuery;
use Gaby\Apps\Api\Career\Application\ReviewStudyCard\ReviewStudyCardCommand;
use Gaby\Apps\Api\Career\Application\ReviewStudyCard\ReviewStudyCardHandler;
use Gaby\Apps\Api\Career\Domain\Career;
use Gaby\Apps\Api\Career\Domain\Exception\StudyCardNotFoundException;
use Gaby\Apps\Api\Career\Domain\Exception\SubjectNotFoundException;
use Gaby\Apps\Api\Career\Domain\Subject;
use Gaby\Apps\Api\Career\Domain\SubjectSection;
use Gaby\Tests\Apps\Api\Career\Doubles\ImmediateTransactionManager;
use Gaby\Tests\Apps\Api\Career\Doubles\InMemoryCareerRepository;
use Gaby\Tests\Apps\Api\Career\Doubles\InMemoryStudyCardRepository;
use Gaby\Tests\Apps\Api\Career\Doubles\InMemorySubjectRepository;
use Gaby\Tests\Apps\Api\Career\Doubles\InMemorySubjectSectionRepository;

function studyCardFixture(): array
{
    $careers = new InMemoryCareerRepository();
    $subjects = new InMemorySubjectRepository();
    $sections = new InMemorySubjectSectionRepository();
    $cards = new InMemoryStudyCardRepository();

    $career = Career::create('Carrera');
    $careers->save($career);
    $subject = Subject::create($career->id(), 'Materia');
    $otherSubject = Subject::create($career->id(), 'Otra materia');
    $subjects->save($subject);
    $subjects->save($otherSubject);

    $section = SubjectSection::create(
        $subject->id(),
        'Parcial 1',
        [],
        [
            ['title' => 'Definición', 'content' => 'La memoria es la retención de información.', 'source' => 'manual'],
            ['title' => null, 'content' => "¿Qué es la atención?\nEs el foco selectivo.", 'source' => 'ai'],
        ]
    );
    $sections->save($section);

    return [
        $subject,
        $otherSubject,
        $cards,
        new GenerateStudyCardsFromNotesHandler($subjects, $sections, $cards, new ImmediateTransactionManager()),
        new ListStudyCardsHandler($subjects, $cards),
        new ReviewStudyCardHandler($subjects, $cards),
    ];
}

test('genera tarjetas desde las notas sin duplicarlas', function (): void {
    [$subject, , , $generate, $list] = studyCardFixture();

    $created = $generate->handle(new GenerateStudyCardsFromNotesCommand($subject->id()));
    $again = $generate->handle(new GenerateStudyCardsFromNotesCommand($subject->id()));
    $cards = $list->handle(new ListStudyCardsQuery($subject->id()));

    expect($created)->toHaveCount(2)
        ->and($again)->toHaveCount(0)
        ->and($cards)->toHaveCount(2)
        ->and($cards[0]->front())->toBe('¿Qué dice "Definición" en Parcial 1?')
        ->and($cards[1]->front())->toBe('¿Qué es la atención?')
        ->and($cards[1]->back())->toBe('Es el foco selectivo.');
});

test('la regeneración forzada reemplaza el mazo y reinicia el espaciado', function (): void {
    [$subject, , , $generate, $list, $review] = studyCardFixture();

    $created = $generate->handle(new GenerateStudyCardsFromNotesCommand($subject->id()));
    $oldIds = array_map(function ($card): string {
        return $card->id();
    }, $created);

    $review->handle(new ReviewStudyCardCommand($subject->id(), $oldIds[0], true));

    $regenerated = $generate->handle(new GenerateStudyCardsFromNotesCommand($subject->id(), true));
    $cards = $list->handle(new ListStudyCardsQuery($subject->id()));

    expect($regenerated)->toHaveCount(2)
        ->and($cards)->toHaveCount(2)
        ->and(array_map(function ($card): string {
            return $card->id();
        }, $regenerated))->not->toBe($oldIds)
        ->and($cards[0]->repetitions())->toBe(0)
        ->and($cards[0]->intervalDays())->toBe(0)
        ->and($cards[0]->lastReviewedAt())->toBeNull();
});

test('revisar una tarjeta aplica el espaciado elegido', function (): void {
    [$subject, , , $generate, , $review] = studyCardFixture();
    $cards = $generate->handle(new GenerateStudyCardsFromNotesCommand($subject->id()));
    $card = $cards[0];

    $known = $review->handle(new ReviewStudyCardCommand(
        $subject->id(),
        $card->id(),
        true
    ));
    expect($known->repetitions())->toBe(1)
        ->and($known->intervalDays())->toBe(1);

    $repeat = $review->handle(new ReviewStudyCardCommand(
        $subject->id(),
        $card->id(),
        false
    ));
    expect($repeat->repetitions())->toBe(0)
        ->and($repeat->intervalDays())->toBe(0);
});

test('no genera tarjetas de una materia inexistente', function (): void {
    [, , , $generate] = studyCardFixture();
    $generate->handle(new GenerateStudyCardsFromNotesCommand('missing'));
})->throws(SubjectNotFoundException::class);

test('no revisa una tarjeta de otra materia', function (): void {
    [$subject, $otherSubject, , $generate, , $review] = studyCardFixture();
    $cards = $generate->handle(new GenerateStudyCardsFromNotesCommand($subject->id()));

    $review->handle(new ReviewStudyCardCommand(
        $otherSubject->id(),
        $cards[0]->id(),
        true
    ));
})->throws(StudyCardNotFoundException::class);
