<?php

declare(strict_types=1);

namespace App\UseCases\Teaching;

use App\Enums\ExerciseFormat;
use App\Events\ExerciseAnswered;
use App\Models\Exercise;
use App\Repositories\ExerciseRepository;

/**
 * Feature 12: the help in steps of the blocks (hint, then blocks, then the answer key). Each step needs more wrong
 * answers, never opens by itself and costs more XP than the one before. The answer key ends the exercise as wrong.
 */
final class OpenExerciseHelp
{
    public const int LAST_STEP = 3;

    public function __construct(private readonly ExerciseRepository $exercises) {}

    public function canOpenNext(Exercise $exercise): bool
    {
        return $exercise->format === ExerciseFormat::Blocks
            && ! $exercise->isOver()
            && $exercise->help_step < self::LAST_STEP
            && $exercise->attempts >= ($exercise->help_step + 1) * (int) config('teaching.help_every_wrong_answers');
    }

    public function nextCost(Exercise $exercise): ?int
    {
        $costs = config('xp.exercise_help_costs');

        return $exercise->help_step < self::LAST_STEP ? (int) $costs[$exercise->help_step] : null;
    }

    public function execute(Exercise $exercise): void
    {
        if (! $this->canOpenNext($exercise)) {
            return;
        }

        $step = $exercise->help_step + 1;
        $this->exercises->openHelpStep($exercise, $step, (int) $this->nextCost($exercise));

        if ($step === self::LAST_STEP) {
            $this->exercises->markEvaluated($exercise, false, 'Você abriu o gabarito: este exercício conta como erro.', 'php');
            ExerciseAnswered::dispatch($exercise->refresh());
        }
    }
}
