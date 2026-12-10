<?php

declare(strict_types=1);

namespace App\UseCases\Reviews;

use App\Events\ReviewEvaluated;
use App\Models\Review;
use App\Models\ReviewComment;
use App\Repositories\ReviewRepository;
use App\Services\Reviews\CommentMatcher;
use App\Services\Reviews\ReviewGrader;
use App\Services\Reviews\ReviewScoreCalculator;

/**
 * Evaluates a submitted review: lines in PHP, language in the validator, metrics and score in PHP again.
 */
final class EvaluateReview
{
    public function __construct(
        private readonly CommentMatcher $commentMatcher,
        private readonly AskValidatorToJudgeReview $askValidator,
        private readonly ReviewGrader $grader,
        private readonly ReviewScoreCalculator $scoreCalculator,
        private readonly ReviewRepository $repository,
        private readonly EvaluateDeepDive $evaluateDeepDive,
    ) {}

    public function execute(Review $review): void
    {
        $pullRequest = $review->pullRequest;
        $answerKey = $pullRequest->answerKey();
        $submittedComments = $review->comments->map(fn (ReviewComment $comment) => $comment->toSubmittedComment())->values()->all();

        $matches = $this->commentMatcher->match($answerKey, $submittedComments);
        $judgement = $this->askValidator->execute($pullRequest->files(), $answerKey, $review->general_comment, $matches, $review->conceptQuestion?->answer, $review->self_explanation);
        $graded = $this->grader->grade($answerKey, $matches, $judgement, $review->action, $review->speed_ratio);
        // dev_3 only: the depth of the deep dive and its follow-up answers enters the score (spec, section 4.1).
        $depthScore = $pullRequest->level->expectsDeepDive() && $review->deepDive !== null ? $this->evaluateDeepDive->execute($review->deepDive) : null;
        $finalScore = $this->scoreCalculator->calculate($graded->metrics, $depthScore);

        // A right verdict with a wrong self-explanation is not mastery (feature 13): it does not pass.
        $passed = $this->scoreCalculator->passed($finalScore) && $judgement->selfExplanationCorrect;

        $this->repository->saveEvaluation($review, $graded, $judgement, $finalScore, $passed);

        ReviewEvaluated::dispatch($review->fresh());
    }
}
