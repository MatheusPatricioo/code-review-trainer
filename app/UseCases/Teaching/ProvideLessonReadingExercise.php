<?php

declare(strict_types=1);

namespace App\UseCases\Teaching;

use App\Data\ExerciseSlot;
use App\Data\ReadingExerciseSpecification;
use App\Enums\ReadingExerciseStatus;
use App\Enums\ReadingExerciseType;
use App\Models\Exercise;
use App\Models\Lesson;
use App\Repositories\ExerciseRepository;
use App\Services\Reading\ReadingExerciseSpecificationPicker;
use App\UseCases\Reading\FindReadingExerciseForTraining;
use App\UseCases\Reading\GenerateReadingExercise;

/**
 * The tracing exercise that opens every round of a lesson (feature 13, technique 4): code about the lesson topic,
 * at my reading stage, answered by running it. Odd rounds ask for the output, even rounds for a variable at a line.
 * Null when the generated one was rejected.
 */
final class ProvideLessonReadingExercise
{
    public function __construct(
        private readonly FindReadingExerciseForTraining $findReadingExercise,
        private readonly ReadingExerciseSpecificationPicker $picker,
        private readonly GenerateReadingExercise $generateReadingExercise,
        private readonly ExerciseRepository $exercises,
    ) {}

    public function execute(Lesson $lesson, ExerciseSlot $slot): ?Exercise
    {
        $type = $lesson->round % 2 === 1 ? ReadingExerciseType::PredictOutput : ReadingExerciseType::TraceVariable;
        $drawn = $this->picker->pick($this->findReadingExercise->currentStage(), $type);
        $specification = new ReadingExerciseSpecification($drawn->type, $drawn->construct, $drawn->stage, "{$lesson->domain} / {$lesson->topic}");

        $readingExercise = $this->generateReadingExercise->execute($specification);

        if ($readingExercise->status !== ReadingExerciseStatus::Ready) {
            return null;
        }

        return $this->exercises->createReading($lesson, $slot, $readingExercise);
    }
}
