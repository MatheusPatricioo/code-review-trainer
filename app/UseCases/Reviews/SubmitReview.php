<?php

declare(strict_types=1);

namespace App\UseCases\Reviews;

use App\Data\ReviewSubmission;
use App\Enums\ReviewStatus;
use App\Exceptions\PullRequestAlreadyReviewedException;
use App\Jobs\EvaluateReviewJob;
use App\Models\PullRequest;
use App\Models\Review;
use App\Repositories\ReviewRepository;
use App\Services\Reviews\ConsequenceSelector;
use App\Services\Reviews\ReferenceTimeCalculator;

/**
 * Saves the review and shows the simulated consequence of the action. No LLM call: the evaluation runs
 * after the concept question is answered.
 */
final class SubmitReview
{
    public function __construct(
        private readonly ConsequenceSelector $consequenceSelector,
        private readonly ReferenceTimeCalculator $referenceTimeCalculator,
        private readonly ReviewRepository $repository,
    ) {}

    public function execute(PullRequest $pullRequest, ReviewSubmission $submission): Review
    {
        if ($pullRequest->isReviewed()) {
            throw new PullRequestAlreadyReviewedException("Pull request {$pullRequest->id} was already reviewed.");
        }

        $answerKey = $pullRequest->answerKey();
        $referenceSeconds = $this->referenceTimeCalculator->seconds($pullRequest->diff, count($pullRequest->files()), $pullRequest->level, $pullRequest->difficulty);

        $review = $this->repository->createSubmitted(
            $pullRequest,
            $submission,
            $this->consequenceSelector->select($submission->action, $answerKey),
            $referenceSeconds,
            $this->referenceTimeCalculator->speedRatio($submission->timeSpentSeconds, $referenceSeconds),
            $answerKey->conceptQuestion?->question,
        );

        // Without a concept question there is nothing to wait for.
        if ($review->status === ReviewStatus::Evaluating) {
            EvaluateReviewJob::dispatch($review->id);
        }

        return $review;
    }
}
