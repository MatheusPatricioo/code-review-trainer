<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Exceptions\InvalidLlmResponseException;
use App\Jobs\Middleware\RetryWhenLlmRateLimited;
use App\Models\Review;
use App\UseCases\Audit\AuditReview;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

/**
 * Audits one review in the queue. An invalid answer (already retried once) is logged and creates no audit:
 * the next audit run may pick the review again.
 */
final class AuditReviewJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    public int $backoff = 60;

    public function __construct(public readonly int $reviewId) {}

    /**
     * @return list<object>
     */
    public function middleware(): array
    {
        return [app(RetryWhenLlmRateLimited::class)];
    }

    public function handle(AuditReview $auditReview): void
    {
        $review = Review::query()->find($this->reviewId);

        if ($review === null) {
            return;
        }

        try {
            $auditReview->execute($review);
        } catch (InvalidLlmResponseException $exception) {
            Log::warning('The review audit got an invalid answer.', ['review_id' => $this->reviewId, 'problem' => $exception->getMessage()]);
        }
    }
}
