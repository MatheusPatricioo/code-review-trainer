<?php

declare(strict_types=1);

namespace App\Services\Reviews;

use App\Data\CommentMatch;
use App\Data\CommentOutcome;
use App\Data\ExplanationJudgement;
use App\Data\ReviewEvaluation;
use App\Enums\CommentResult;
use App\Enums\ReviewVerdict;

/**
 * Turns line matches and the validator's judgements into the review result. All counting happens here, in PHP.
 */
final class ReviewGrader
{
    public function __construct(private readonly LegacyReviewScoreCalculator $scoreCalculator) {}

    /**
     * @param  list<CommentMatch>  $matches
     * @param  array<int, ExplanationJudgement>  $judgements  Keyed by the position of the comment in $matches.
     */
    public function grade(int $issuesTotal, array $matches, array $judgements, ReviewVerdict $verdict): ReviewEvaluation
    {
        $outcomes = [];
        $foundIssueIndexes = [];
        $falsePositives = 0;

        foreach ($matches as $position => $match) {
            $judgement = $judgements[$position] ?? null;
            $result = $this->resultOf($match, $judgement);

            if ($result === CommentResult::Found) {
                $foundIssueIndexes[$match->issueIndex] = true;
            }

            if ($result === CommentResult::FalsePositive) {
                $falsePositives++;
            }

            $outcomes[] = new CommentOutcome($match->comment, $result, $match->issueIndex, $judgement->feedback ?? '');
        }

        $issuesFound = count($foundIssueIndexes);
        $verdictCorrect = $verdict === ($issuesTotal > 0 ? ReviewVerdict::RequestChanges : ReviewVerdict::Approve);

        return new ReviewEvaluation(
            $outcomes,
            $issuesTotal,
            $issuesFound,
            $falsePositives,
            $verdictCorrect,
            $this->scoreCalculator->calculate($issuesTotal, $issuesFound, $falsePositives, $verdictCorrect),
        );
    }

    private function resultOf(CommentMatch $match, ?ExplanationJudgement $judgement): CommentResult
    {
        if ($match->issueIndex !== null) {
            return $judgement?->correct === true ? CommentResult::Found : CommentResult::WrongExplanation;
        }

        return $match->isAlternative ? CommentResult::Alternative : CommentResult::FalsePositive;
    }
}
