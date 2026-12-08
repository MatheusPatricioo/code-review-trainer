<?php

declare(strict_types=1);

namespace App\Services\Progress;

use Carbon\CarbonImmutable;

/**
 * How many days in a row I trained. The streak ends today, or yesterday while today is not over.
 */
final class TrainingStreakCalculator
{
    /**
     * @param  list<CarbonImmutable>  $trainingMoments
     */
    public function calculate(array $trainingMoments, CarbonImmutable $today): int
    {
        $trainedDays = array_flip(array_map(fn (CarbonImmutable $moment): string => $moment->toDateString(), $trainingMoments));

        $day = $today->startOfDay();

        if (! isset($trainedDays[$day->toDateString()])) {
            $day = $day->subDay();
        }

        $streak = 0;

        while (isset($trainedDays[$day->toDateString()])) {
            $streak++;
            $day = $day->subDay();
        }

        return $streak;
    }
}
