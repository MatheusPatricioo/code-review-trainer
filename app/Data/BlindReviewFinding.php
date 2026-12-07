<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\IssueSeverity;

/**
 * A problem found by the independent validator, which reviewed the pull request without the answer key.
 */
final readonly class BlindReviewFinding
{
    public function __construct(
        public LineRange $lines,
        public IssueSeverity $severity,
        public string $explanation,
    ) {}
}
