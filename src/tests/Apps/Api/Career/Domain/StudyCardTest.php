<?php

declare(strict_types=1);

use Gaby\Apps\Api\Career\Domain\StudyCard;
use Gaby\Apps\Api\Career\Domain\StudyCardSchedule;

test('una tarjeta nueva nace pendiente y con la fecha de creación', function (): void {
    $card = StudyCard::create(
        'subject-1',
        'section-1',
        'note-1',
        '  ¿Qué es la memoria? ',
        '  Es la capacidad de retener información. ',
        '2026-11-27 10:00:00'
    );

    expect($card->front())->toBe('¿Qué es la memoria?')
        ->and($card->back())->toBe('Es la capacidad de retener información.')
        ->and($card->repetitions())->toBe(0)
        ->and($card->intervalDays())->toBe(0)
        ->and($card->createdAt())->toBe('2026-11-27 10:00:00')
        ->and($card->isDue('2026-11-27 10:00:00'))->toBeTrue()
        ->and($card->isDue('2026-11-26 10:00:00'))->toBeFalse();
});

test('el repaso espaciado crece y Repetir reinicia con diez minutos', function (): void {
    $first = StudyCardSchedule::review(true, 0, 0, '2026-11-27 10:00:00');
    expect($first['intervalDays'])->toBe(1)
        ->and($first['nextReviewAt'])->toBe('2026-11-28 10:00:00');

    $second = StudyCardSchedule::review(true, 1, 1, '2026-11-28 10:00:00');
    expect($second['intervalDays'])->toBe(6)
        ->and($second['nextReviewAt'])->toBe('2026-12-04 10:00:00')
        ->and($second['repetitions'])->toBe(2);

    $third = StudyCardSchedule::review(true, 2, 6, '2026-12-04 10:00:00');
    expect($third['intervalDays'])->toBe(15)
        ->and($third['nextReviewAt'])->toBe('2026-12-19 10:00:00');

    $repeat = StudyCardSchedule::review(false, 5, 30, '2026-11-27 10:00:00');
    expect($repeat['repetitions'])->toBe(0)
        ->and($repeat['intervalDays'])->toBe(0)
        ->and($repeat['nextReviewAt'])->toBe('2026-11-27 10:10:00');
});

test('applyReview actualiza el estado de la tarjeta', function (): void {
    $card = StudyCard::create('s', null, null, 'Pregunta', 'Respuesta', '2026-11-27 10:00:00');
    $card->applyReview(StudyCardSchedule::review(true, 0, 0, '2026-11-27 10:00:00'));

    expect($card->repetitions())->toBe(1)
        ->and($card->intervalDays())->toBe(1)
        ->and($card->nextReviewAt())->toBe('2026-11-28 10:00:00')
        ->and($card->lastReviewedAt())->toBe('2026-11-27 10:00:00')
        ->and($card->isDue('2026-11-28 09:59:59'))->toBeFalse();
});

test('rechaza frentes y respuestas vacíos', function (): void {
    StudyCard::create('s', null, null, ' ', 'Respuesta', '2026-11-27 10:00:00');
})->throws(InvalidArgumentException::class, 'Card front is required.');
