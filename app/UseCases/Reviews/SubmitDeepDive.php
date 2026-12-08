<?php

declare(strict_types=1);

namespace App\UseCases\Reviews;

use App\Enums\ReviewStatus;
use App\Exceptions\DeepDiveStepNotAllowedException;
use App\Jobs\AskFollowUpQuestionJob;
use App\Models\Review;
use App\Repositories\DeepDiveRepository;

/**
 * Saves my deep dive (spec, section 4.1) and asks for the first follow-up question in the queue.
 */
final class SubmitDeepDive
{
    public function __construct(private readonly DeepDiveRepository $deepDives) {}

    public function execute(Review $review, string $text): void
    {
        if ($review->status !== ReviewStatus::AwaitingDeepDive) {
            throw new DeepDiveStepNotAllowedException("Review {$review->id} is not waiting for a deep dive.");
        }

        $deepDive = $this->deepDives->create($review, $text);

        AskFollowUpQuestionJob::dispatch($deepDive->id);
    }
}
