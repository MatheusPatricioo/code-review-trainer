<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Data\CommentOutcome;
use App\Data\PullRequestTopic;
use App\Data\ReviewEvaluation;
use App\Enums\ReviewVerdict;
use App\Models\PullRequest;
use App\Models\Review;

final class ReviewRepository
{
    /**
     * @return list<int>
     */
    public function reviewedPullRequestIds(): array
    {
        return Review::query()->pluck('pull_request_id')->map(fn (mixed $id): int => (int) $id)->all();
    }

    /**
     * Topics of the pull requests I reviewed last, most recent first.
     *
     * @return list<PullRequestTopic>
     */
    public function latestReviewedTopics(int $count): array
    {
        return Review::query()
            ->with('pullRequest')
            ->latest('id')
            ->limit($count)
            ->get()
            ->map(fn (Review $review): PullRequestTopic => $review->pullRequest->pullRequestTopic())
            ->all();
    }

    public function create(PullRequest $pullRequest, ReviewVerdict $verdict, ReviewEvaluation $evaluation): Review
    {
        return Review::query()->create([
            'pull_request_id' => $pullRequest->id,
            'verdict' => $verdict,
            'comments' => array_map(fn (CommentOutcome $outcome): array => [
                'file' => $outcome->comment->file,
                'line' => $outcome->comment->line,
                'body' => $outcome->comment->body,
                'result' => $outcome->result->value,
                'issue_index' => $outcome->issueIndex,
                'feedback' => $outcome->feedback,
            ], $evaluation->outcomes),
            'issues_total' => $evaluation->issuesTotal,
            'issues_found' => $evaluation->issuesFound,
            'false_positives' => $evaluation->falsePositives,
            'verdict_correct' => $evaluation->verdictCorrect,
            'score' => $evaluation->score,
        ]);
    }
}
