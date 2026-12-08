<?php

declare(strict_types=1);

namespace App\Services\Levels;

use App\Data\CriterionProgress;
use App\Data\LevelCriteria;
use App\Data\PromotionProgress;
use App\Data\ReviewRecord;
use App\Enums\DemotionReason;
use App\Enums\PromotionCriterion;
use App\Services\Progress\DomainPerformanceCalculator;

/**
 * Promotion and demotion criteria (spec, section 8.4), from the reviews of the current level only (spec, section 4.3).
 */
final class LevelEvaluator
{
    public function __construct(
        private readonly LevelCriteria $criteria,
        private readonly DomainPerformanceCalculator $domainPerformance = new DomainPerformanceCalculator,
    ) {}

    /**
     * Each criterion is measured over the latest reviews of the window and is met only once the window is full.
     *
     * @param  list<ReviewRecord>  $reviews  oldest first
     */
    public function promotionProgress(array $reviews): PromotionProgress
    {
        $window = array_slice($reviews, -$this->criteria->promotionWindow);
        $windowIsFull = count($reviews) >= $this->criteria->promotionWindow;

        $average = $window === [] ? null : $this->average($window);
        $weakestDomain = $window === [] ? null : min(array_map(fn ($performance): float => $performance->averageScore, $this->domainPerformance->calculate($window)));
        $falsePositiveRate = $window === [] ? null : $this->falsePositiveRate($window);

        return new PromotionProgress(count($reviews), $this->criteria->promotionWindow, [
            new CriterionProgress(PromotionCriterion::Average, $average, $this->criteria->promotionMinAverage,
                $windowIsFull && $average >= $this->criteria->promotionMinAverage),
            new CriterionProgress(PromotionCriterion::Domains, $weakestDomain, $this->criteria->promotionMinDomainAverage,
                $windowIsFull && $weakestDomain >= $this->criteria->promotionMinDomainAverage),
            new CriterionProgress(PromotionCriterion::FalsePositives, $falsePositiveRate, $this->criteria->promotionMaxFalsePositiveRate,
                $windowIsFull && $falsePositiveRate <= $this->criteria->promotionMaxFalsePositiveRate),
        ]);
    }

    /**
     * The first demotion criterion that holds, or null.
     *
     * @param  list<ReviewRecord>  $reviews  oldest first
     * @param  int  $highestLessonRound  the highest round among the lessons of the level not mastered yet (0 without any)
     */
    public function demotionReason(array $reviews, int $highestLessonRound): ?DemotionReason
    {
        if (count($reviews) >= $this->criteria->demotionWindow
            && $this->average(array_slice($reviews, -$this->criteria->demotionWindow)) < $this->criteria->demotionMaxAverage) {
            return DemotionReason::LowAverage;
        }

        if ($highestLessonRound - 1 >= $this->criteria->demotionFailedLessonRounds) {
            return DemotionReason::RepeatedLessonFailure;
        }

        if ($this->hasNoProgress($reviews)) {
            return DemotionReason::NoProgress;
        }

        return null;
    }

    /**
     * With enough reviews, the latest half does not beat the half before it.
     *
     * @param  list<ReviewRecord>  $reviews
     */
    private function hasNoProgress(array $reviews): bool
    {
        if (count($reviews) < $this->criteria->stagnationReviews) {
            return false;
        }

        $half = intdiv($this->criteria->stagnationReviews, 2);
        $latest = array_slice($reviews, -$half);
        $before = array_slice($reviews, -2 * $half, $half);

        return $this->average($latest) <= $this->average($before);
    }

    /**
     * @param  non-empty-list<ReviewRecord>  $reviews
     */
    private function average(array $reviews): float
    {
        return round(array_sum(array_map(fn (ReviewRecord $review): float => $review->finalScore, $reviews)) / count($reviews), 2);
    }

    /**
     * @param  non-empty-list<ReviewRecord>  $reviews
     */
    private function falsePositiveRate(array $reviews): float
    {
        $comments = array_sum(array_map(fn (ReviewRecord $review): int => $review->commentCount, $reviews));

        if ($comments === 0) {
            return 0.0;
        }

        return round(array_sum(array_map(fn (ReviewRecord $review): int => $review->falsePositiveCount, $reviews)) / $comments, 3);
    }
}
