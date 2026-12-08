<?php

declare(strict_types=1);

namespace App\Services\Progress;

use App\Data\TopicSchedule;
use Carbon\CarbonImmutable;
use InvalidArgumentException;

/**
 * Spaced repetition (spec, section 8.5): a mastered topic comes back after growing intervals; failing it
 * takes the mastery away and makes it a priority until I pass it again (a new lesson masters it again).
 */
final class SpacedRepetitionScheduler
{
    /**
     * @param  list<int>  $intervalsInDays  config/progress.php
     */
    public function __construct(private readonly array $intervalsInDays)
    {
        if ($intervalsInDays === []) {
            throw new InvalidArgumentException('Spaced repetition needs at least one interval.');
        }
    }

    public function afterMastery(CarbonImmutable $now): TopicSchedule
    {
        return new TopicSchedule(true, 0, $now->addDays($this->intervalsInDays[0]));
    }

    public function afterReview(TopicSchedule $schedule, bool $passed, CarbonImmutable $now): TopicSchedule
    {
        if ($schedule->mastered && ! $passed) {
            return new TopicSchedule(false, 0, $now);
        }

        if (! $schedule->isDue($now) || ! $passed) {
            return $schedule;
        }

        if (! $schedule->mastered) {
            return new TopicSchedule(false, 0, null);
        }

        $nextStep = min($schedule->reviewStep + 1, count($this->intervalsInDays) - 1);

        return new TopicSchedule(true, $nextStep, $now->addDays($this->intervalsInDays[$nextStep]));
    }
}
