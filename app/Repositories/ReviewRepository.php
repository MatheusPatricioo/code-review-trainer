<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Data\PullRequestTopic;
use App\Data\ReviewSubmission;
use App\Enums\ReviewStatus;
use App\Models\PullRequest;
use App\Models\Review;
use Illuminate\Support\Facades\DB;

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

    /**
     * Saves the submitted review, its comments and the concept question it is waiting for.
     */
    public function createSubmitted(
        PullRequest $pullRequest,
        ReviewSubmission $submission,
        string $consequence,
        int $referenceTimeSeconds,
        float $speedRatio,
        ?string $conceptQuestion,
    ): Review {
        return DB::transaction(function () use ($pullRequest, $submission, $consequence, $referenceTimeSeconds, $speedRatio, $conceptQuestion): Review {
            $review = Review::query()->create([
                'pull_request_id' => $pullRequest->id,
                'action' => $submission->action,
                'general_comment' => $submission->generalComment,
                'consequence' => $consequence,
                'time_spent_seconds' => $submission->timeSpentSeconds,
                'reference_time_seconds' => $referenceTimeSeconds,
                'speed_ratio' => $speedRatio,
                'status' => $conceptQuestion !== null ? ReviewStatus::AwaitingConceptAnswer : ReviewStatus::Evaluating,
            ]);

            foreach ($submission->comments as $position => $comment) {
                $review->comments()->create([
                    'position' => $position,
                    'file' => $comment->file,
                    'line_start' => $comment->lines->start,
                    'line_end' => $comment->lines->end,
                    'severity' => $comment->severity,
                    'body' => $comment->body,
                    'suggested_fix' => $comment->hasSuggestedFix() ? $comment->suggestedFix : null,
                ]);
            }

            if ($conceptQuestion !== null) {
                $review->conceptQuestion()->create(['question' => $conceptQuestion]);
            }

            return $review;
        });
    }
}
