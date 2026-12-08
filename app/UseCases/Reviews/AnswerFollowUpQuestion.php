<?php

declare(strict_types=1);

namespace App\UseCases\Reviews;

use App\Enums\ReviewStatus;
use App\Exceptions\DeepDiveStepNotAllowedException;
use App\Jobs\AskFollowUpQuestionJob;
use App\Jobs\EvaluateReviewJob;
use App\Models\FollowUpQuestion;
use App\Repositories\DeepDiveRepository;

/**
 * Saves my answer to a follow-up question: the next question comes in the queue; after the last one, the review goes to evaluation.
 */
final class AnswerFollowUpQuestion
{
    public function __construct(private readonly DeepDiveRepository $deepDives) {}

    public function execute(FollowUpQuestion $question, string $answer): void
    {
        $review = $question->deepDive->review;

        if ($question->isAnswered() || $review->status !== ReviewStatus::AwaitingFollowUp) {
            throw new DeepDiveStepNotAllowedException("Follow-up question {$question->id} was already answered.");
        }

        $this->deepDives->saveAnswer($question, $answer);

        if ($question->position < (int) config('review.deep_dive.follow_up_questions')) {
            AskFollowUpQuestionJob::dispatch($question->deep_dive_id);

            return;
        }

        $review->update(['status' => ReviewStatus::Evaluating]);
        EvaluateReviewJob::dispatch($review->id);
    }
}
