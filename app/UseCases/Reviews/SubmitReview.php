<?php

declare(strict_types=1);

namespace App\UseCases\Reviews;

use App\Data\ReviewComment;
use App\Enums\ReviewVerdict;
use App\Exceptions\PullRequestAlreadyReviewedException;
use App\Models\PullRequest;
use App\Models\Review;
use App\Repositories\ReviewRepository;
use App\Services\Reviews\CommentMatcher;
use App\Services\Reviews\ReviewGrader;

final class SubmitReview
{
    public function __construct(
        private readonly CommentMatcher $commentMatcher,
        private readonly JudgeReviewExplanations $judgeExplanations,
        private readonly ReviewGrader $grader,
        private readonly ReviewRepository $repository,
    ) {}

    /**
     * @param  list<ReviewComment>  $comments
     */
    public function execute(PullRequest $pullRequest, array $comments, ReviewVerdict $verdict): Review
    {
        if ($pullRequest->isReviewed()) {
            throw new PullRequestAlreadyReviewedException("Pull request {$pullRequest->id} was already reviewed.");
        }

        $answerKey = $pullRequest->answerKey();
        $matches = $this->commentMatcher->match($answerKey, $comments);
        $judgements = $this->judgeExplanations->execute($pullRequest->files()[0]->after, $answerKey, $matches);
        $evaluation = $this->grader->grade(count($answerKey->issues), $matches, $judgements, $verdict);

        return $this->repository->create($pullRequest, $verdict, $evaluation);
    }
}
