<?php

declare(strict_types=1);

namespace App\Services\Progress;

use App\Data\ReviewRecord;
use App\Data\TimelinePoint;

/**
 * The points of the evolution charts (spec, sections 6.1 and 8.1), one per review, with the trailing moving average of the score.
 */
final class ReviewTimelineBuilder
{
    /**
     * @param  list<ReviewRecord>  $reviews  oldest first
     * @return list<TimelinePoint>
     */
    public function build(array $reviews, int $movingAverageWindow): array
    {
        $points = [];
        $scores = [];

        foreach ($reviews as $review) {
            $scores[] = $review->finalScore;
            $window = array_slice($scores, -$movingAverageWindow);

            $points[] = new TimelinePoint(
                evaluatedAt: $review->evaluatedAt,
                score: $review->finalScore,
                movingAverage: round(array_sum($window) / count($window), 2),
                speedRatio: $review->speedRatio,
                detectionRate: $review->detectionRate,
                falsePositiveCount: $review->falsePositiveCount,
            );
        }

        return $points;
    }
}
