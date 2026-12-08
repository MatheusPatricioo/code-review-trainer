<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\Severity;

/**
 * A problem found by the independent validator, which reviewed the pull request without the answer key.
 */
final readonly class BlindReviewFinding
{
    public function __construct(
        public string $file,
        public LineRange $lines,
        public Severity $severity,
        public string $explanation,
    ) {}
}
