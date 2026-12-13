<?php

declare(strict_types=1);

namespace App\Services\Profile;

use App\Data\CalibrationRow;
use App\Data\ConfidenceOutcome;
use App\Enums\Confidence;

/**
 * Calibration (feature 13): for each declared confidence, how often I was right. Well calibrated means
 * "tenho certeza" is right far more often than "chutei". "Right" is a passed review, the same as for mastery.
 */
final class CalibrationCalculator
{
    /**
     * @param  list<ConfidenceOutcome>  $outcomes
     * @return list<CalibrationRow>
     */
    public function calculate(array $outcomes): array
    {
        return array_map(function (Confidence $confidence) use ($outcomes): CalibrationRow {
            $ofConfidence = array_filter($outcomes, fn (ConfidenceOutcome $outcome): bool => $outcome->confidence === $confidence);
            $passedCount = count(array_filter($ofConfidence, fn (ConfidenceOutcome $outcome): bool => $outcome->passed));

            return new CalibrationRow($confidence, count($ofConfidence), $ofConfidence === [] ? null : $passedCount / count($ofConfidence));
        }, Confidence::cases());
    }
}
