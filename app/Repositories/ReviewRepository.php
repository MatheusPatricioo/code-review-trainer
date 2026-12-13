<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Data\DashboardFilter;
use App\Data\DomainOutcome;
use App\Data\GradedReview;
use App\Data\PullRequestTopic;
use App\Data\ReviewJudgement;
use App\Data\ReviewRecord;
use App\Data\ReviewSubmission;
use App\Enums\ReviewStatus;
use App\Enums\Track;
use App\Models\PullRequest;
use App\Models\Review;
use App\Models\ReviewComment;
use Carbon\CarbonImmutable;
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
                'self_explanation_correct' => $judgement->selfExplanationCorrect,
                'self_explanation_feedback' => $judgement->selfExplanationFeedback,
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

    /**
     * @return array<int, int>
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
     * My evaluated reviews of a track, newest first: the domain of each pull request and whether the review passed
     * (the review checklist, feature 13).
     *
     * @return list<DomainOutcome>
     */
    public function domainOutcomes(Track $track): array
    {
        return Review::query()
            ->with('pullRequest')
            ->where('status', ReviewStatus::Evaluated)
            ->whereHas('pullRequest', fn ($pullRequests) => $pullRequests->where('track', $track))
            ->latest('id')
            ->get()
            ->map(fn (Review $review): DomainOutcome => new DomainOutcome($review->pullRequest->domain, (bool) $review->passed))
            ->values()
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
                'self_explanation' => $submission->selfExplanation,
                'confidence' => $submission->confidence,
                'consequence' => $consequence,
                'time_spent_seconds' => $submission->timeSpentSeconds,
                'reference_time_seconds' => $referenceTimeSeconds,
                'speed_ratio' => $speedRatio,
                'status' => $conceptQuestion !== null ? ReviewStatus::AwaitingConceptAnswer : ReviewStatus::afterConceptQuestion($pullRequest->level),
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

    /**
     * Evaluated reviews that match the filters (from $since, before $until), oldest first, as the progress calculations see them.
     * The level criteria leave the level exam reviews out (feature 7 decisions).
     *
     * @return list<ReviewRecord>
     */
    public function evaluatedRecords(DashboardFilter $filter, ?CarbonImmutable $since, ?CarbonImmutable $until = null, bool $withExamReviews = true): array
    {
        return Review::query()
            ->with('pullRequest')
            ->withCount('comments')
            ->where('status', ReviewStatus::Evaluated)
            ->whereNotNull('evaluated_at')
            ->whereNotNull('final_score')
            ->whereHas('pullRequest', fn ($query) => $query
                ->where('track', $filter->track->value)
                ->when($filter->level !== null, fn ($query) => $query->where('level', $filter->level?->value))
                ->when($filter->domain !== null, fn ($query) => $query->where('domain', $filter->domain)))
            ->when(! $withExamReviews, fn ($query) => $query->whereDoesntHave('pullRequest.examItem'))
            ->when($since !== null, fn ($query) => $query->where('evaluated_at', '>=', $since))
            ->when($until !== null, fn ($query) => $query->where('evaluated_at', '<', $until))
            ->orderBy('evaluated_at')
            ->orderBy('id')
            ->get()
            ->map(fn (Review $review): ReviewRecord => new ReviewRecord(
                evaluatedAt: $review->evaluated_at->toImmutable(),
                domain: $review->pullRequest->domain,
                topic: $review->pullRequest->topic,
                finalScore: (float) $review->final_score,
                passed: (bool) $review->passed,
                detectionRate: $review->issues_total === 0 ? null : $review->detection_rate,
                falsePositiveCount: (int) $review->false_positive_count,
                verdictCorrect: (bool) $review->verdict_correct,
                severityAccuracy: $review->severity_accuracy,
                speedRatio: $review->speed_ratio,
                timeSpentSeconds: $review->time_spent_seconds,
                commentCount: (int) $review->comments_count,
            ))
            ->all();
    }

    /**
     * When each review was evaluated, for the training streak.
     *
     * @return list<CarbonImmutable>
     */
    public function evaluationMoments(): array
    {
        return Review::query()
            ->whereNotNull('evaluated_at')
            ->pluck('evaluated_at')
            ->map(fn (mixed $moment): CarbonImmutable => CarbonImmutable::parse($moment))
            ->all();
    }
}
