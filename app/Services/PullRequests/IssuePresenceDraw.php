<?php

declare(strict_types=1);

namespace App\Services\PullRequests;

use Closure;

/**
 * Decides in PHP, not in the LLM, whether the next pull request has problems (spec, section 5.3:
 * about 25% to 30% of the pull requests are correct; the share is in config/review.php).
 */
final class IssuePresenceDraw
{
    /** @var Closure(): float */
    private readonly Closure $randomFraction;

    /**
     * @param  float  $cleanRatio  Share of correct pull requests, from 0 to 1.
     * @param  (Closure(): float)|null  $randomFraction  A number from 0 (inclusive) to 1 (exclusive); random by default.
     */
    public function __construct(
        private readonly float $cleanRatio,
        ?Closure $randomFraction = null,
    ) {
        $this->randomFraction = $randomFraction ?? fn (): float => random_int(0, PHP_INT_MAX - 1) / PHP_INT_MAX;
    }

    public function withIssues(): bool
    {
        return ($this->randomFraction)() >= $this->cleanRatio;
    }
}
