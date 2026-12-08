<?php

declare(strict_types=1);

namespace App\UseCases\Teaching;

use App\Jobs\GenerateLessonExerciseJob;
use App\Models\Lesson;
use App\Repositories\ExerciseRepository;
use App\Repositories\MistakeSummaryRepository;
use App\Services\Teaching\LessonRoundPlanner;
use LogicException;

/**
 * Plans the round in PHP and asks the queue for every exercise that is not ready yet, one job per exercise.
 */
final class PrepareLessonExercises
{
    public function __construct(
        private readonly LessonRoundPlanner $planner,
        private readonly MistakeSummaryRepository $summaries,
        private readonly ExerciseRepository $exercises,
    ) {}

    public function execute(Lesson $lesson): void
    {
        $summary = $this->summaries->forRound($lesson, $lesson->round)
            ?? throw new LogicException("Lesson {$lesson->id} has no mistake summary for round {$lesson->round}.");

        foreach ($this->planner->plan($lesson->difficulty, $summary->misread_code) as $slot) {
            if ($this->exercises->readyAt($lesson, $lesson->round, $slot->position) === null) {
                GenerateLessonExerciseJob::dispatch($lesson->id, $lesson->round, $slot);
            }
        }
    }
}
