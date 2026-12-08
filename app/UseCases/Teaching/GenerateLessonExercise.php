<?php

declare(strict_types=1);

namespace App\UseCases\Teaching;

use App\Data\ExerciseSlot;
use App\Data\GeneratedTeachingExercise;
use App\Models\Exercise;
use App\Models\Lesson;
use App\Repositories\ExerciseRepository;
use App\Repositories\MistakeSummaryRepository;
use App\Services\Teaching\ExerciseCodeChecker;
use Illuminate\Support\Facades\Log;
use LogicException;

/**
 * One generation attempt of a teaching exercise: the generator writes, the code-runner proves the tests
 * (code exercises) and the independent validator checks the statement and the solution.
 * Saved ready or rejected with the reason; invalid JSON from the generator throws instead.
 */
final class GenerateLessonExercise
{
    public function __construct(
        private readonly AskGeneratorForTeachingExercise $askGenerator,
        private readonly ExerciseCodeChecker $codeChecker,
        private readonly CheckTeachingExercise $checkExercise,
        private readonly MistakeSummaryRepository $summaries,
        private readonly ExerciseRepository $exercises,
    ) {}

    public function execute(Lesson $lesson, ExerciseSlot $slot): Exercise
    {
        $summary = $this->summaries->forRound($lesson, $lesson->round)
            ?? throw new LogicException("Lesson {$lesson->id} has no mistake summary for round {$lesson->round}.");

        $generated = $this->askGenerator->execute($lesson, $summary, $slot);

        if ($slot->type->isCode()) {
            $problem = $this->codeChecker->problemWith($generated);

            if ($problem !== null) {
                return $this->reject($lesson, $generated, $problem);
            }
        }

        $verdict = $this->checkExercise->execute($lesson, $generated);

        if (! $verdict->approved) {
            return $this->reject($lesson, $generated, 'The validator did not approve: '.$verdict->problems, $verdict->checkedBy);
        }

        return $this->exercises->createReady($lesson, $generated, $verdict->checkedBy);
    }

    private function reject(Lesson $lesson, GeneratedTeachingExercise $generated, string $reason, ?string $validatedBy = null): Exercise
    {
        Log::info('Generated teaching exercise rejected.', ['type' => $generated->slot->type->value, 'reason' => $reason]);

        return $this->exercises->createRejected($lesson, $generated, $reason, $validatedBy);
    }
}
