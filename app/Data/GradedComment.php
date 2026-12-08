<?php

declare(strict_types=1);

namespace App\Data;

/**
 * One comment after the evaluation. The booleans and the quality are null when they do not apply
 * (only comments matched to an issue have them).
 */
final readonly class GradedComment
{
    public function __construct(
        public CommentMatch $match,
        public ?string $matchedIssueId,
        public ?bool $explanationCorrect,
        public ?bool $severityCorrect,
        public ?float $quality,
        public string $feedback,
    ) {}

    public function isFalsePositive(): bool
    {
        return $this->match->isFalsePositive();
    }

    public function foundTheIssue(): bool
    {
        return $this->matchedIssueId !== null && $this->explanationCorrect === true;
    }
}
