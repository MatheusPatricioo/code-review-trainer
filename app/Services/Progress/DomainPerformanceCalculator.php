<?php

declare(strict_types=1);

namespace App\Services\Progress;

use App\Data\DomainPerformance;
use App\Data\ReviewRecord;

/**
 * Where I am strong and where I am weak (spec, section 8.1): reviews, average score and pass rate per domain.
 */
final class DomainPerformanceCalculator
{
    /**
     * @param  list<ReviewRecord>  $reviews
     * @return list<DomainPerformance> ordered by domain
     */
    public function calculate(array $reviews): array
    {
        $reviewsByDomain = [];

        foreach ($reviews as $review) {
            $reviewsByDomain[$review->domain][] = $review;
        }

        ksort($reviewsByDomain);

        $performances = [];

        foreach ($reviewsByDomain as $domain => $domainReviews) {
            $count = count($domainReviews);
            $passedCount = count(array_filter($domainReviews, fn (ReviewRecord $review): bool => $review->passed));

            $performances[] = new DomainPerformance(
                domain: (string) $domain,
                reviewCount: $count,
                averageScore: round(array_sum(array_map(fn (ReviewRecord $review): float => $review->finalScore, $domainReviews)) / $count, 2),
                passRate: round($passedCount / $count, 3),
            );
        }

        return $performances;
    }
}
