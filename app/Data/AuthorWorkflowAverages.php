<?php

declare(strict_types=1);

namespace App\Data;

/**
 * The author side in the dashboard: how many pull requests I opened and my average scores.
 */
final readonly class AuthorWorkflowAverages
{
    public function __construct(
        public int $count,
        public AuthorWorkflowScores $scores,
    ) {}
}
