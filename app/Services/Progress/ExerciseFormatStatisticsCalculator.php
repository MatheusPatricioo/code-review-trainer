<?php

declare(strict_types=1);

namespace App\Services\Progress;

use App\Data\ExerciseFormatStatistics;
use App\Data\ExerciseOutcome;
use App\Enums\ExerciseFormat;

/**
 * Feature 12: exercises and right answers (without help) by format, and the format of the last exercises over time.
 */
final class ExerciseFormatStatisticsCalculator
{
    /**
     * @param  list<ExerciseOutcome>  $outcomes  oldest first
     */
    public function calculate(array $outcomes, int $timelineSize): ExerciseFormatStatistics
    {
        $byFormat = [];

        foreach (ExerciseFormat::cases() as $format) {
            $ofFormat = array_values(array_filter($outcomes, fn (ExerciseOutcome $outcome): bool => $outcome->format === $format));

            if ($ofFormat !== []) {
                $right = count(array_filter($ofFormat, fn (ExerciseOutcome $outcome): bool => $outcome->right));
                $byFormat[] = ['format' => $format, 'count' => count($ofFormat), 'rightRate' => round($right / count($ofFormat), 2)];
            }
        }

        return new ExerciseFormatStatistics(
            $byFormat,
            array_map(
                fn (ExerciseOutcome $outcome): array => ['format' => $outcome->format, 'right' => $outcome->right],
                array_slice($outcomes, -$timelineSize),
            ),
        );
    }
}
