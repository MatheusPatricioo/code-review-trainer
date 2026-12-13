<?php

declare(strict_types=1);

namespace App\Data;

/**
 * The part of the evaluation that needs language, judged by the validator. Scores go from 0 to 1.
 */
final readonly class ReviewJudgement
{
    /**
     * @param  list<CommentJudgement>  $comments  One for each comment, in the order of the review.
     */
    public function __construct(
        public array $comments,
        public float $prioritizationScore,
        public float $conceptAnswerScore,
        public string $conceptAnswerFeedback,
        public bool $selfExplanationCorrect,
        public string $selfExplanationFeedback,
        public string $feedback,
        public string $evaluatedBy,
    ) {}
}
