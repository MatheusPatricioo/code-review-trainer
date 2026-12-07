<?php

declare(strict_types=1);

namespace App\Data;

final readonly class ReviewEvaluation
{
    /**
     * @param  list<CommentOutcome>  $outcomes  One per comment, in the order they were written.
     */
    public function __construct(
        public array $outcomes,
        public int $issuesTotal,
        public int $issuesFound,
        public int $falsePositives,
        public bool $verdictCorrect,
        public float $score,
    ) {}
}
