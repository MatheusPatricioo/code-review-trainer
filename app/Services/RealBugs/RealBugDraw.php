<?php

declare(strict_types=1);

namespace App\Services\RealBugs;

use Closure;

/**
 * Decides in PHP whether a pull request recreates a real bug (spec 5.6), by the configured share.
 */
final class RealBugDraw
{
    /** @var Closure(): float */
    private readonly Closure $randomFraction;

    /**
     * @param  float  $share  Share of pull requests that recreate a real bug, from 0 to 1.
     * @param  (Closure(): float)|null  $randomFraction  A number from 0 (inclusive) to 1 (exclusive); random by default.
     */
    public function __construct(
        private readonly float $share,
        ?Closure $randomFraction = null,
    ) {
        $this->randomFraction = $randomFraction ?? fn (): float => random_int(0, PHP_INT_MAX - 1) / PHP_INT_MAX;
    }

    public function picksRealBug(): bool
    {
        return ($this->randomFraction)() < $this->share;
    }
}
