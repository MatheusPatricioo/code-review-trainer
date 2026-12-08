<?php

declare(strict_types=1);

namespace App\Services\Progress;

use App\Data\JudgementAccuracy;
use App\Data\ReviewRecord;

/**
 * Verdict and severity accuracy (spec, section 8.1). Severity counts only the reviews where a comment found an issue.
 */
final class JudgementAccuracyCalculator
{
    /**
     * @param  list<ReviewRecord>  $reviews
     */
    public function calculate(array $reviews): JudgementAccuracy
    {
        if ($reviews === []) {
            return new JudgementAccuracy(null, null);
        }

        $rightVerdicts = count(array_filter($reviews, fn (ReviewRecord $review): bool => $review->verdictCorrect));

        $severityAccuracies = array_values(array_filter(
            array_map(fn (ReviewRecord $review): ?float => $review->severityAccuracy, $reviews),
            fn (?float $accuracy): bool => $accuracy !== null,
        ));

        return new JudgementAccuracy(
            verdictAccuracy: round($rightVerdicts / count($reviews), 3),
            severityAccuracy: $severityAccuracies === [] ? null : round(array_sum($severityAccuracies) / count($severityAccuracies), 3),
        );
    }
}
