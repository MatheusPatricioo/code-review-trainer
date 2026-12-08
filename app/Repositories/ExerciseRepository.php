<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Data\ExerciseSlot;
use App\Data\GeneratedTeachingExercise;
use App\Enums\ExerciseStatus;
use App\Enums\ExerciseType;
use App\Models\Exercise;
use App\Models\Lesson;
use App\Models\ReadingExercise;

final class ExerciseRepository
{
    public function readyAt(Lesson $lesson, int $round, int $position): ?Exercise
    {
        return $lesson->exercises()
            ->where('round', $round)
            ->where('position', $position)
            ->where('status', ExerciseStatus::Ready)
            ->first();
    }

    public function readyCountForRound(Lesson $lesson): int
    {
        return $lesson->exercises()->where('round', $lesson->round)->where('status', ExerciseStatus::Ready)->count();
    }

    public function createReady(Lesson $lesson, GeneratedTeachingExercise $generated, string $validatedBy): Exercise
    {
        return Exercise::query()->create([
            ...$this->attributes($lesson, $generated),
            'status' => ExerciseStatus::Ready,
            'validated_by' => $validatedBy,
        ]);
    }

    public function createRejected(Lesson $lesson, GeneratedTeachingExercise $generated, string $reason, ?string $validatedBy = null): Exercise
    {
        return Exercise::query()->create([
            ...$this->attributes($lesson, $generated),
            'status' => ExerciseStatus::Rejected,
            'rejection_reason' => $reason,
            'validated_by' => $validatedBy,
        ]);
    }

    /**
     * A reading exercise of the reading mode, used as one exercise of the round (its answer was already checked by running it).
     */
    public function createReading(Lesson $lesson, ExerciseSlot $slot, ReadingExercise $readingExercise): Exercise
    {
        return Exercise::query()->create([
            'lesson_id' => $lesson->id,
            'round' => $lesson->round,
            'position' => $slot->position,
            'type' => ExerciseType::Reading,
            'difficulty' => $slot->difficulty,
            'statement' => $readingExercise->question,
            'reading_exercise_id' => $readingExercise->id,
            'status' => ExerciseStatus::Ready,
            'generated_by' => $readingExercise->generated_by,
            'validated_by' => $readingExercise->validated_by,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function attributes(Lesson $lesson, GeneratedTeachingExercise $generated): array
    {
        return [
            'lesson_id' => $lesson->id,
            'round' => $lesson->round,
            'position' => $generated->slot->position,
            'type' => $generated->slot->type,
            'difficulty' => $generated->slot->difficulty,
            'statement' => $generated->statement,
            'starting_code' => $generated->startingCode,
            'hidden_tests' => $generated->hiddenTests,
            'solution' => $generated->solution,
            'fixed_code' => $generated->fixedCode,
            'generated_by' => $generated->generatedBy,
        ];
    }
}
