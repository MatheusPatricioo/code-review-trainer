<?php

declare(strict_types=1);

namespace App\Data;

/**
 * The author side of a pull request, each from 0 to 10, apart from the review scores (spec 3.2.1).
 */
final readonly class AuthorWorkflowScores
{
    public function __construct(
        public float $branch,
        public float $commits,
        public float $pullRequest,
    ) {}
}
