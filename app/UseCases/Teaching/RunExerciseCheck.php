<?php

declare(strict_types=1);

namespace App\UseCases\Teaching;

use App\Data\ExerciseCheckResult;
use App\Models\Exercise;
use App\Services\Teaching\ExerciseAnswerChecker;

/**
 * "Rodar checagem": runs the automatic check on my code without sending it, so it never counts as an attempt.
 */
final class RunExerciseCheck
{
    public function __construct(private readonly ExerciseAnswerChecker $checker) {}

    public function execute(Exercise $exercise, string $answer): ExerciseCheckResult
    {
        return $this->checker->check($exercise, $answer);
    }
}
