<?php

declare(strict_types=1);

namespace App\Services\PullRequests;

use App\Data\LineRange;

/**
 * Decides whether a line (or range) points at the same place as another range, allowing a small tolerance.
 */
final class LineMatcher
{
    public function __construct(private readonly int $toleranceInLines) {}

    public function lineMatches(int $line, LineRange $range): bool
    {
        return $line >= $range->start - $this->toleranceInLines
            && $line <= $range->end + $this->toleranceInLines;
    }

    /**
     * The ranges share at least one line (no tolerance).
     */
    public function rangesOverlap(LineRange $first, LineRange $second): bool
    {
        return $first->start <= $second->end && $second->start <= $first->end;
    }

    public function rangesMatch(LineRange $first, LineRange $second): bool
    {
        return $first->start <= $second->end + $this->toleranceInLines
            && $second->start <= $first->end + $this->toleranceInLines;
    }
}
