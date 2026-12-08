<?php

declare(strict_types=1);

namespace App\Services\Levels;

use App\Data\ExamEvolutionPoint;
use App\Data\ExamGrade;

/**
 * Evolution between level exams (spec, section 8.3): only the core has a fixed difficulty, so only its score is compared.
 */
final class ExamEvolutionCalculator
{
    /**
     * @param  list<ExamGrade>  $grades  oldest first
     * @return list<ExamEvolutionPoint>
     */
    public function calculate(array $grades): array
    {
        $points = [];
        $previous = null;

        foreach ($grades as $grade) {
            $points[] = new ExamEvolutionPoint($grade->coreScore, $previous === null ? null : round($grade->coreScore - $previous, 2));
            $previous = $grade->coreScore;
        }

        return $points;
    }
}
