<?php

declare(strict_types=1);

namespace App\UseCases\Reading;

use App\Enums\ReadingExerciseType;
use App\Jobs\GenerateReadingExerciseJob;
use App\Models\ReadingExercise;
use App\Services\Reading\ReadingExerciseSpecificationPicker;

/**
 * "Next exercise": reuses a ready one of my stage when there is one; otherwise asks the queue to generate one
 * (generated again when rejected) and returns null, so the caller waits.
 */
final class RequestReadingExercise
{
    public function __construct(
        private readonly FindReadingExerciseForTraining $findExercise,
        private readonly ReadingExerciseSpecificationPicker $specificationPicker,
    ) {}

    public function execute(?ReadingExerciseType $type = null): ?ReadingExercise
    {
        $ready = $this->findExercise->execute($type);

        if ($ready !== null) {
            return $ready;
        }

        GenerateReadingExerciseJob::dispatch($this->specificationPicker->pick($this->findExercise->currentStage(), $type));

        return null;
    }
}
