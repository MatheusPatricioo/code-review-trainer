<?php

declare(strict_types=1);

namespace App\Services\Levels;

use App\Data\ReviewRecord;
use App\Enums\ExamAvailability;

/**
 * When the level exam unlocks (spec, sections 4.3, 8.3 and 8.8): after the minimum number of reviews in the level or with
 * a full XP bar, earlier with high scores in the first reviews, and never while the reinforcement of a failed exam is pending.
 */
final class ExamUnlockEvaluator
{
    public function __construct(
        private readonly int $minReviews,
        private readonly int $earlyReviews,
        private readonly float $earlyMinAverage,
    ) {}

    /**
     * @param  list<ReviewRecord>  $reviews  the reviews of the current level since entering it, oldest first
     */
    public function availability(array $reviews, bool $reinforcementPending, bool $xpBarFull = false): ExamAvailability
    {
        if ($reinforcementPending) {
            return ExamAvailability::Locked;
        }

        if (count($reviews) >= $this->minReviews || $xpBarFull) {
            return ExamAvailability::Unlocked;
        }

        if ($this->startedVeryWell($reviews)) {
            return ExamAvailability::UnlockedEarly;
        }

        return ExamAvailability::EarlyRequestOnly;
    }

    /**
     * @param  list<ReviewRecord>  $reviews
     */
    public function reviewsMissing(array $reviews): int
    {
        return max(0, $this->minReviews - count($reviews));
    }

    /**
     * @param  list<ReviewRecord>  $reviews
     */
    private function startedVeryWell(array $reviews): bool
    {
        if (count($reviews) < $this->earlyReviews) {
            return false;
        }

        $first = array_slice($reviews, 0, $this->earlyReviews);

        return array_sum(array_map(fn (ReviewRecord $review): float => $review->finalScore, $first)) / count($first) >= $this->earlyMinAverage;
    }
}
