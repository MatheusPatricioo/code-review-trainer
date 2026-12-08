<?php

declare(strict_types=1);

namespace App\UseCases\Teaching;

use App\Data\ExerciseSlot;
use App\Enums\ReadingExerciseStatus;
use App\Enums\ReadingExerciseType;
use App\Models\Exercise;
use App\Models\Lesson;
use App\Repositories\ExerciseRepository;
use App\Repositories\ReadingExerciseRepository;
use App\Services\Reading\ReadingExerciseSpecificationPicker;
use App\UseCases\Reading\FindReadingExerciseForTraining;
use App\UseCases\Reading\GenerateReadingExercise;

/**
 * The reading exercise of a round (when the mistake came from misreading the code): reuses a ready one I have not
 * answered, or generates one with the reading mode flow at my reading stage. Only types answered by running the code,
 * so the lesson gets the result at once. Null when the generated one was rejected.
 */
final class ProvideLessonReadingExercise
{
    public function __construct(
        private readonly ReadingExerciseRepository $readingExercises,
        private readonly FindReadingExerciseForTraining $findReadingExercise,
        private readonly ReadingExerciseSpecificationPicker $picker,
        private readonly GenerateReadingExercise $generateReadingExercise,
        private readonly ExerciseRepository $exercises,
    ) {}

    public function execute(Lesson $lesson, ExerciseSlot $slot): ?Exercise
    {
        $readingExercise = $this->readingExercises->findReadyUnansweredForLesson()
            ?? $this->generateReadingExercise->execute($this->picker->pick($this->findReadingExercise->currentStage(), ReadingExerciseType::PredictOutput));

        if ($readingExercise->status !== ReadingExerciseStatus::Ready) {
            return null;
        }

        return $this->exercises->createReading($lesson, $slot, $readingExercise);
    }
}
