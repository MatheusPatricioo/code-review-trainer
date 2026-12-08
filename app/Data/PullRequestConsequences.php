<?php

declare(strict_types=1);

namespace App\Data;

/**
 * The simulated outcome of each review action (spec, section 3.1), generated with the pull request.
 */
final readonly class PullRequestConsequences
{
    public function __construct(
        public string $approveAndMerge,
        public string $requestChanges,
        public string $comment,
    ) {}
}
