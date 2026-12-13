<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\Confidence;

/**
 * One evaluated review for the calibration chart: how sure I said I was and whether the review passed.
 */
final readonly class ConfidenceOutcome
{
    public function __construct(
        public Confidence $confidence,
        public bool $passed,
    ) {}
}
