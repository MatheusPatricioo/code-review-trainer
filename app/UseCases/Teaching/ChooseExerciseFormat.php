<?php

declare(strict_types=1);

namespace App\UseCases\Teaching;

use App\Enums\Level;
use App\Models\Exercise;
use App\Repositories\ExerciseRepository;
use App\Services\Teaching\ExerciseFormatPlanner;

/**
 * Feature 12: a code exercise gets its format the first time it opens, and keeps it.
 */
final class ChooseExerciseFormat
{
    public function __construct(
        private readonly ExerciseFormatPlanner $planner,
        private readonly ExerciseRepository $exercises,
    ) {}

    public function execute(Exercise $exercise): void
    {
        if (! $exercise->type->isCode() || $exercise->format !== null || $exercise->isOver()) {
            return;
        }

        $this->exercises->chooseFormat($exercise, $this->planner->formatFor($exercise, Level::from($exercise->lesson->level)), reason: null);
    }
}
