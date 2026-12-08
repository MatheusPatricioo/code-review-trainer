<?php

declare(strict_types=1);

namespace App\Services\Progress;

use App\Data\ReviewRecord;
use App\Data\ReviewTotals;

/**
 * Total pull requests reviewed and the average time per review (spec, section 8.1).
 */
final class ReviewTotalsCalculator
{
    /**
     * @param  list<ReviewRecord>  $reviews
     */
    public function calculate(array $reviews): ReviewTotals
    {
        if ($reviews === []) {
            return new ReviewTotals(0, null);
        }

        $totalSeconds = array_sum(array_map(fn (ReviewRecord $review): int => $review->timeSpentSeconds, $reviews));

        return new ReviewTotals(count($reviews), (int) round($totalSeconds / count($reviews)));
    }
}
