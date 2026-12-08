<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Data\GradedReview;
use App\Data\PullRequestTopic;
use App\Data\ReviewJudgement;
use App\Data\ReviewSubmission;
use App\Enums\ReviewStatus;
use App\Models\PullRequest;
use App\Models\Review;
use App\Models\ReviewComment;
use Illuminate\Support\Facades\DB;

final class ReviewRepository
{
    /**
     * Saves the metrics, the score and what was decided about each comment and about the concept answer.
     */
    public function saveEvaluation(Review $review, GradedReview $graded, ReviewJudgement $judgement, float $finalScore, bool $passed): void
    {
        DB::transaction(function () use ($review, $graded, $judgement, $finalScore, $passed): void {
            $metrics = $graded->metrics;

            $review->update([
                'status' => ReviewStatus::Evaluated,
                'issues_total' => $graded->issuesTotal,
                'issues_found' => $graded->issuesFound,
                'detection_rate' => $metrics->detectionRate,
                'false_positive_count' => $metrics->falsePositiveCount,
                'explanation_score' => $metrics->explanationScore,
                'severity_accuracy' => $metrics->severityAccuracy,
                'verdict_correct' => $metrics->verdictCorrect,
                'comment_quality' => $metrics->commentQuality,
                'prioritization_score' => $metrics->prioritizationScore,
                'noise_ratio' => $metrics->noiseRatio,
                'actionability_score' => $metrics->actionabilityScore,
                'concept_answer_score' => $metrics->conceptAnswerScore,
                'final_score' => $finalScore,
                'passed' => $passed,
                'feedback' => $judgement->feedback,
                'evaluated_by' => $judgement->evaluatedBy,
                'evaluated_at' => now(),
                'evaluation_error' => null,
            ]);

            $review->comments->each(function (ReviewComment $comment, int $position) use ($graded): void {
                $gradedComment = $graded->comments[$position];

                $comment->update([
                    'matched_issue_id' => $gradedComment->matchedIssueId,
                    'is_alternative' => $gradedComment->match->isAlternative,
                    'is_false_positive' => $gradedComment->isFalsePositive(),
                    'explanation_correct' => $gradedComment->explanationCorrect,
                    'severity_correct' => $gradedComment->severityCorrect,
                    'quality_score' => $gradedComment->quality,
                    'feedback' => $gradedComment->feedback,
                ]);
            });

            $review->conceptQuestion?->update(['score' => $judgement->conceptAnswerScore, 'feedback' => $judgement->conceptAnswerFeedback]);
        });
    }

    public function markEvaluationFailed(Review $review, string $reason): void
    {
        $review->update(['status' => ReviewStatus::EvaluationFailed, 'evaluation_error' => $reason]);
    }

    /**
     * @return list<int>
     */
    /**
     * The latest evaluated reviews (with a pass or fail), newest first.
     *
     * @return list<Review>
     */
    public function latestJudged(int $count): array
    {
        return Review::query()
            ->where('status', ReviewStatus::Evaluated)
            ->whereNotNull('passed')
            ->latest('id')
            ->limit($count)
            ->get()
            ->all();
    }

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
