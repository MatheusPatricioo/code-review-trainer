<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Enums\ReviewStatus;
use App\Exceptions\InvalidLlmResponseException;
use App\Jobs\Middleware\RetryWhenLlmRateLimited;
use App\Models\Review;
use App\Repositories\ReviewRepository;
use App\UseCases\Reviews\EvaluateReview;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/**
 * Evaluates a review in the queue. An unavailable validator fails the job so it runs again later;
 * an invalid answer (already retried once) or the last failed try marks the evaluation as failed.
 */
final class EvaluateReviewJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 10;

    public int $backoff = 60;

    public function __construct(public readonly int $reviewId) {}

    /**
     * @return list<object>
     */
    public function middleware(): array
    {
        return [app(RetryWhenLlmRateLimited::class)];
    }

    public function handle(EvaluateReview $evaluateReview, ReviewRepository $repository): void
    {
        $review = $this->waitingReview();

        if ($review === null) {
            return;
        }

        try {
            $evaluateReview->execute($review);
        } catch (InvalidLlmResponseException $exception) {
            $repository->markEvaluationFailed($review, $exception->getMessage());
        }
    }

    public function failed(Throwable $exception): void
    {
        $review = $this->waitingReview();

        if ($review !== null) {
            app(ReviewRepository::class)->markEvaluationFailed($review, $exception->getMessage());
        }
    }

    private function waitingReview(): ?Review
    {
        $review = Review::query()->find($this->reviewId);

        return $review?->status === ReviewStatus::Evaluating ? $review : null;
    }
}
