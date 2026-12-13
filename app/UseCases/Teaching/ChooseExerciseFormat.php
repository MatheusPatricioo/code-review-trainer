<?php

declare(strict_types=1);

namespace App\UseCases\Teaching;

use App\Data\ExerciseFormatHistory;
use App\Data\ExerciseOutcome;
use App\Enums\Level;
use App\Models\Exercise;
use App\Repositories\ExerciseRepository;
use App\Services\Teaching\ExerciseFormatPlanner;

/**
 * Feature 12: a code exercise gets its format the first time it opens, from the level and the last exercises, and
 * keeps it.
 */
final class ChooseExerciseFormat
{
    private const int HISTORY_SIZE = 5;

    public function __construct(
        private readonly ExerciseFormatPlanner $planner,
        private readonly ExerciseRepository $exercises,
    ) {}

    public function execute(Exercise $exercise): void
    {
        if (! $exercise->type->isCode() || $exercise->format !== null || $exercise->isOver()) {
            return;
        }

        $lesson = $exercise->lesson;
        $concept = ['domain' => $lesson->domain, 'topic' => $lesson->topic];
        $history = new ExerciseFormatHistory(
            $this->outcomes($this->exercises->finishedWithFormat($lesson->track, $lesson->level, null, $exercise->id, self::HISTORY_SIZE)),
            $this->outcomes($this->exercises->finishedWithFormat($lesson->track, null, $concept, $exercise->id, 1))[0] ?? null,
            $this->outcomes($this->exercises->finishedWithFormat($lesson->track, null, null, $exercise->id, 1))[0] ?? null,
        );

        $decision = $this->planner->decide($exercise, Level::from($lesson->level), $history);
        $this->exercises->chooseFormat($exercise, $decision->format, $decision->reason, $decision->offerEasier);
    }

    /**
     * @param  list<Exercise>  $finished
     * @return list<ExerciseOutcome>
     */
    private function outcomes(array $finished): array
    {
        $maxAttempts = (int) config('teaching.mastery.max_attempts_to_count');

        return array_map(fn (Exercise $exercise): ExerciseOutcome => ExerciseOutcome::of($exercise, $maxAttempts), $finished);
    }
}
