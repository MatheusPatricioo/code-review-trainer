<?php

declare(strict_types=1);

namespace App\UseCases\Teaching;

use App\Models\Review;
use App\Repositories\MistakeSummaryRepository;
use App\Repositories\ReviewRepository;

/**
 * The failed reviews in a row that call for a consolidated summary (config/teaching.php), oldest first;
 * null when the latest ones are not all failed or one of them is already in a consolidated summary.
 */
final class FindRepeatedFailures
{
    public function __construct(
        private readonly ReviewRepository $reviews,
        private readonly MistakeSummaryRepository $summaries,
    ) {}

    /**
     * @return list<Review>|null
     */
    public function execute(): ?array
    {
        $count = (int) config('teaching.consolidated_after_failures');
        $latest = $this->reviews->latestJudged($count);

        if (count($latest) < $count || in_array(true, array_map(fn (Review $review): bool => (bool) $review->passed, $latest), true)) {
            return null;
        }

        $reviewIds = array_map(fn (Review $review): int => $review->id, $latest);

        return $this->summaries->anyIsInAConsolidatedSummary($reviewIds) ? null : array_reverse($latest);
    }
}
