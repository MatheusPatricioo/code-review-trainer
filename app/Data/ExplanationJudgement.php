<?php

declare(strict_types=1);

namespace App\Data;

/**
 * The validator's opinion on whether a comment explains the real problem.
 */
final readonly class ExplanationJudgement
{
    public function __construct(
        public bool $correct,
        public string $feedback,
    ) {}
}
