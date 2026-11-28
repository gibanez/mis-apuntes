<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Domain;

use DateTimeImmutable;

/**
 * Pure spaced-repetition schedule. "Lo sé" grows the interval (1, 6, 15, 38…)
 * and "Repetir" resets it and brings the card back in ten minutes.
 */
final class StudyCardSchedule
{
    public const REPEAT_MINUTES = 10;
    public const FIRST_INTERVAL_DAYS = 1;
    public const SECOND_INTERVAL_DAYS = 6;

    /**
     * @return array{repetitions: int, intervalDays: int, nextReviewAt: string, lastReviewedAt: string}
     */
    public static function review(bool $remembered, int $repetitions, int $intervalDays, string $now): array
    {
        $moment = new DateTimeImmutable($now);
        $nextRepetitions = $remembered ? $repetitions + 1 : 0;

        if (!$remembered) {
            $interval = 0;
            $next = $moment->modify('+' . self::REPEAT_MINUTES . ' minutes');
        } else {
            if ($nextRepetitions === 1) {
                $interval = self::FIRST_INTERVAL_DAYS;
            } elseif ($nextRepetitions === 2) {
                $interval = self::SECOND_INTERVAL_DAYS;
            } else {
                $interval = max(1, (int) round(max($intervalDays, 1) * 2.5));
            }
            $next = $moment->modify('+' . $interval . ' days');
        }

        return [
            'repetitions' => $nextRepetitions,
            'intervalDays' => $interval,
            'nextReviewAt' => $next->format('Y-m-d H:i:s'),
            'lastReviewedAt' => $moment->format('Y-m-d H:i:s'),
        ];
    }
}
