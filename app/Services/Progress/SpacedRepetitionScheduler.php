<?php

declare(strict_types=1);

namespace App\Services\Progress;

use App\Data\TopicSchedule;
use App\Enums\Confidence;
use Carbon\CarbonImmutable;
use InvalidArgumentException;

/**
 * Spaced repetition (feature 13): a topic I fail comes back after the first interval (1 day); each due review I pass
 * moves it one step up the ladder (3, 7, 14, 30 days); failing again sends it back to the first step and takes the
 * mastery away.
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

    /**
     * A mastered lesson masters the topic; the reviews keep the schedule the failed review started.
     */
    public function afterMastery(TopicSchedule $schedule): TopicSchedule
    {
        return new TopicSchedule(true, $schedule->reviewStep, $schedule->nextReviewAt);
    }

    /**
     * A mistake made while sure (technique 5) is due right away: it comes back on the next pull request.
     */
    public function afterReview(TopicSchedule $schedule, bool $passed, CarbonImmutable $now, ?Confidence $confidence = null): TopicSchedule
    {
        if (! $passed) {
            return new TopicSchedule(false, 0, $confidence === Confidence::Sure ? $now : $now->addDays($this->intervalsInDays[0]));
        }

        if (! $schedule->isDue($now)) {
            return $schedule;
        }

        $nextStep = min($schedule->reviewStep + 1, count($this->intervalsInDays) - 1);

        return new TopicSchedule($schedule->mastered, $nextStep, $now->addDays($this->intervalsInDays[$nextStep]));
    }
}
