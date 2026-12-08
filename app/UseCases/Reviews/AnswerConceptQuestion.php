<?php

declare(strict_types=1);

namespace App\UseCases\Reviews;

use App\Enums\ReviewStatus;
use App\Exceptions\ConceptQuestionAlreadyAnsweredException;
use App\Jobs\EvaluateReviewJob;
use App\Models\Review;
use Illuminate\Support\Facades\DB;

/**
 * Saves my answer to the "why" question; then the review goes to evaluation, or to the deep dive on dev_3.
 */
final class AnswerConceptQuestion
{
    public function execute(Review $review, string $answer): void
    {
        if ($review->status !== ReviewStatus::AwaitingConceptAnswer) {
            throw new ConceptQuestionAlreadyAnsweredException("The concept question of review {$review->id} was already answered.");
        }

        $nextStatus = ReviewStatus::afterConceptQuestion($review->pullRequest->level);

        DB::transaction(function () use ($review, $answer, $nextStatus): void {
            $review->conceptQuestion()->sole()->update(['answer' => $answer, 'answered_at' => now()]);
            $review->update(['status' => $nextStatus]);
        });

        if ($nextStatus === ReviewStatus::Evaluating) {
            EvaluateReviewJob::dispatch($review->id);
        }
    }
}
