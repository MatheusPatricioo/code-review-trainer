<?php

declare(strict_types=1);

namespace App\UseCases\Levels;

use App\Data\ReadingExerciseSpecification;
use App\Jobs\GenerateReadingExerciseJob;
use App\Models\ReadingExamAttempt;
use App\Models\ReadingExamItem;
use App\Repositories\ReadingExamRepository;
use App\Repositories\ReadingExerciseRepository;
use App\Services\Reading\ReadingExerciseSpecificationPicker;

/**
 * Gives each empty item a ready exercise of its construct and stage answered by running the code; when none exists,
 * generates one in the queue (again after the waiting limit). Called again while waiting.
 */
final class FillReadingExam
{
    public function __construct(
        private readonly ReadingExamRepository $exams,
        private readonly ReadingExerciseRepository $exercises,
        private readonly ReadingExerciseSpecificationPicker $specificationPicker,
    ) {}

    public function execute(ReadingExamAttempt $attempt): void
    {
        foreach ($attempt->items()->whereNull('reading_exercise_id')->get() as $item) {
            $exercise = $this->exercises->findReadyForExam($item->construct, $item->stage, $this->specificationPicker->executionTypes($item->stage));

            if ($exercise !== null) {
                $this->exams->assignExercise($item, $exercise);

                continue;
            }

            if ($this->generationIsPending($item)) {
                continue;
            }

            GenerateReadingExerciseJob::dispatch(new ReadingExerciseSpecification($item->type, $item->construct, $item->stage));
            $this->exams->markGenerationRequested($item);
        }
    }

    private function generationIsPending(ReadingExamItem $item): bool
    {
        return $item->generation_requested_at !== null
            && $item->generation_requested_at->gt(now()->subMinutes((int) config('reading.on_demand_wait_minutes')));
    }
}
