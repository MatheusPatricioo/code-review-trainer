<?php

declare(strict_types=1);

namespace App\Data;

/**
 * How a review was judged, by the original evaluation or by an auditor. Null means the auditor did not judge it
 * (a human only gives a score).
 */
final readonly class ReviewAssessment
{
    /**
     * @param  list<string>|null  $foundIssueIds  answer key issues found with a correct explanation
     * @param  list<int>|null  $falsePositiveCommentIndexes
     */
    public function __construct(
        public float $score,
        public ?array $foundIssueIds = null,
        public ?array $falsePositiveCommentIndexes = null,
        public ?bool $verdictCorrect = null,
    ) {}
}
