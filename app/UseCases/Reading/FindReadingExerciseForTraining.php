<?php

declare(strict_types=1);

namespace App\UseCases\Reading;

use App\Enums\ReadingExerciseType;
use App\Models\ReadingExercise;
use App\Repositories\ReadingExerciseRepository;
use App\Services\Reading\ReadingStageCalculator;

/**
 * A ready exercise of my current stage that I have not answered yet, if there is one.
 */
final class FindReadingExerciseForTraining
{
    public function __construct(
        private readonly ReadingExerciseRepository $repository,
        private readonly ReadingStageCalculator $stageCalculator,
    ) {}

    public function execute(?ReadingExerciseType $type = null, ?string $construct = null): ?ReadingExercise
    {
        return $this->repository->findReadyUnanswered($this->currentStage(), $type, $construct);
    }

    public function currentStage(): int
    {
        return $this->stageCalculator->stageAfter($this->repository->trainingResults());
    }
}
