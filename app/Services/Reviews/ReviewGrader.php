<?php

declare(strict_types=1);

namespace App\Services\Reviews;

use App\Data\AnswerKey;
use App\Data\AnswerKeyIssue;
use App\Data\CommentMatch;
use App\Data\GradedComment;
use App\Data\GradedReview;
use App\Data\ReviewJudgement;
use App\Data\ReviewMetrics;
use App\Enums\ReviewAction;

/**
 * Everything of the evaluation that is not language, in PHP (spec, section 6): an issue only counts as found
 * when the lines match AND the validator says the explanation is right.
 */
final class ReviewGrader
{
    public function __construct(
        private readonly VerdictJudge $verdictJudge,
        private readonly JudgementMetricsCalculator $judgementMetrics,
    ) {}

    /**
     * @param  list<CommentMatch>  $matches
     */
    public function grade(AnswerKey $answerKey, array $matches, ReviewJudgement $judgement, ReviewAction $action, float $speedRatio): GradedReview
    {
        $gradedComments = array_map(
            fn (CommentMatch $match, int $position): GradedComment => $this->gradeComment($answerKey, $match, $judgement, $position),
            $matches,
            array_keys($matches),
        );

        $issuesTotal = count($answerKey->issues);
        $issuesFound = count(array_unique(array_map(
            fn (GradedComment $comment): string => (string) $comment->matchedIssueId,
            array_filter($gradedComments, fn (GradedComment $comment): bool => $comment->foundTheIssue()),
        )));
        $matchedToIssue = array_values(array_filter($gradedComments, fn (GradedComment $comment): bool => $comment->matchedIssueId !== null));
        $found = array_values(array_filter($gradedComments, fn (GradedComment $comment): bool => $comment->foundTheIssue()));
        $submittedComments = array_map(fn (CommentMatch $match) => $match->comment, $matches);

        $metrics = new ReviewMetrics(
            detectionRate: $issuesTotal === 0 ? 1.0 : round($issuesFound / $issuesTotal, 3),
            falsePositiveCount: count(array_filter($gradedComments, fn (GradedComment $comment): bool => $comment->isFalsePositive())),
            explanationScore: $this->share($matchedToIssue, fn (GradedComment $comment): bool => $comment->explanationCorrect === true),
            severityAccuracy: $this->share($found, fn (GradedComment $comment): bool => $comment->severityCorrect === true),
            verdictCorrect: $this->verdictJudge->isCorrect($action, $answerKey),
            commentQuality: $matchedToIssue === [] ? null : round(array_sum(array_map(fn (GradedComment $comment): float => (float) $comment->quality, $matchedToIssue)) / count($matchedToIssue), 3),
            prioritizationScore: $judgement->prioritizationScore,
            noiseRatio: round($this->judgementMetrics->noiseRatio($submittedComments), 3),
            actionabilityScore: round($this->judgementMetrics->actionability($submittedComments), 3),
            conceptAnswerScore: $judgement->conceptAnswerScore,
            speedRatio: $speedRatio,
            hasIssues: $issuesTotal > 0,
            hasSeriousIssue: array_filter($answerKey->issues, fn (AnswerKeyIssue $issue): bool => $issue->severity->isRelevant()) !== [],
        );

        return new GradedReview($gradedComments, $issuesTotal, $issuesFound, $metrics);
    }

    private function gradeComment(AnswerKey $answerKey, CommentMatch $match, ReviewJudgement $judgement, int $position): GradedComment
    {
        $commentJudgement = $judgement->comments[$position] ?? null;
        $feedback = $commentJudgement->feedback ?? '';

        if ($match->issueIndex === null) {
            return new GradedComment($match, null, null, null, null, $feedback);
        }

        $issue = $answerKey->issues[$match->issueIndex];

        return new GradedComment(
            $match,
            $issue->id,
            $commentJudgement?->explanationCorrect ?? false,
            $match->comment->severity === $issue->severity,
            $commentJudgement->quality ?? 0.0,
            $feedback,
        );
    }

    /**
     * @param  list<GradedComment>  $comments
     * @param  callable(GradedComment): bool  $condition
     */
    private function share(array $comments, callable $condition): ?float
    {
        if ($comments === []) {
            return null;
        }

        return round(count(array_filter($comments, $condition)) / count($comments), 3);
    }
}
