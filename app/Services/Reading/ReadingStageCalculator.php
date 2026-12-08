<?php

declare(strict_types=1);

namespace App\Services\Reading;

/**
 * Adaptive difficulty inside the reading level (spec, sections 4.0 and 4.3): replays my results in order,
 * moving up a stage after doing well in a full window and down after wrong answers in a row.
 */
final class ReadingStageCalculator
{
    /**
     * @param  list<bool>  $results  whether each training attempt was right, oldest first (warm-ups left out)
     */
    public function stageAfter(array $results): int
    {
        $progression = config('reading.progression');
        $lastStage = max(array_keys(config('reading.stages')));

        $stage = 1;
        $window = [];
        $wrongInARow = 0;

        foreach ($results as $isCorrect) {
            $window[] = $isCorrect;
            $wrongInARow = $isCorrect ? 0 : $wrongInARow + 1;

            if ($wrongInARow >= $progression['fall_back_after_wrong_in_a_row'] && $stage > 1) {
                $stage--;
                [$window, $wrongInARow] = [[], 0];

                continue;
            }

            $recent = array_slice($window, -$progression['advance_window']);

            if (count($recent) === $progression['advance_window']
                && count(array_filter($recent)) >= $progression['advance_min_correct']
                && $stage < $lastStage) {
                $stage++;
                [$window, $wrongInARow] = [[], 0];
            }
        }

        return $stage;
    }
}
