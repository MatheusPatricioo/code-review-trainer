<?php

declare(strict_types=1);

namespace App\UseCases\Reviews;

use App\Enums\ReviewStatus;
use App\Jobs\EvaluateReviewJob;
use App\Models\Review;

/**
 * Sends a review whose evaluation failed back to the evaluation job. Any other review is left as it is.
 */
final class EvaluateReviewAgain
{
    public function execute(Review $review): void
    {
        if ($review->status !== ReviewStatus::EvaluationFailed) {
            return;
        }

        $review->update(['status' => ReviewStatus::Evaluating, 'evaluation_error' => null]);

        EvaluateReviewJob::dispatch($review->id);
    }
}
