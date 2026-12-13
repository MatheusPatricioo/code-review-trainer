<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\Confidence;

/**
 * One bar of the calibration chart: how many reviews I sent with this confidence and the share that passed
 * (null without reviews).
 */
final readonly class CalibrationRow
{
    public function __construct(
        public Confidence $confidence,
        public int $reviewCount,
        public ?float $correctRate,
    ) {}
}
