<?php

declare(strict_types=1);

namespace App\Data;

/**
 * What the validator said about one comment: whether it explains the real problem, its quality (0 to 1) and the feedback.
 */
final readonly class CommentJudgement
{
    public function __construct(
        public bool $explanationCorrect,
        public float $quality,
        public string $feedback,
    ) {}
}
