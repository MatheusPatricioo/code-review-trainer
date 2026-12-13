<?php

declare(strict_types=1);

namespace App\UseCases\Teaching;

use App\Models\Exercise;
use App\Repositories\ExerciseRepository;
use App\Services\Teaching\ExerciseFormatPlanner;

/**
 * Feature 12: I accept the offer of an easier format, before the first attempt. Only once, and only if offered.
 */
final class TakeEasierExerciseFormat
{
    public function __construct(
        private readonly ExerciseFormatPlanner $planner,
        private readonly ExerciseRepository $exercises,
    ) {}

    public function execute(Exercise $exercise): void
    {
        $easier = $exercise->format?->easier();

        if (! $exercise->easier_format_offered || $exercise->attempts > 0 || $easier === null || ! $this->planner->canShow($exercise, $easier)) {
            return;
        }

        $this->exercises->chooseFormat($exercise, $easier, "Você escolheu tentar com {$easier->label()} primeiro.", offerEasier: false);
    }
}
