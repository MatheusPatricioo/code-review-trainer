<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Data\ExerciseSlot;
use App\Enums\ExerciseStatus;
use App\Enums\ExerciseType;
use App\Exceptions\InvalidLlmResponseException;
use App\Jobs\Middleware\RetryWhenLlmRateLimited;
use App\Models\Exercise;
use App\Models\Lesson;
use App\Repositories\ExerciseRepository;
use App\Repositories\LessonRepository;
use App\UseCases\Teaching\GenerateLessonExercise;
use App\UseCases\Teaching\ProvideLessonReadingExercise;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

/**
 * Generates one exercise of a round. A discarded exercise or an invalid answer leads to a new try, up to the limit
 * of config/teaching.php; after that, the lesson keeps a preparation error and the page offers to try again.
 */
final class GenerateLessonExerciseJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 10;

    public int $backoff = 60;

    public function __construct(
        public readonly int $lessonId,
        public readonly int $round,
        public readonly ExerciseSlot $slot,
        public readonly int $attempt = 1,
    ) {}

    /**
     * @return list<object>
     */
    public function middleware(): array
    {
        return [app(RetryWhenLlmRateLimited::class)];
    }

    public function handle(
        GenerateLessonExercise $generateExercise,
        ProvideLessonReadingExercise $provideReadingExercise,
        ExerciseRepository $exercises,
        LessonRepository $lessons,
    ): void {
        $lesson = Lesson::query()->find($this->lessonId);

        if ($lesson === null || $lesson->round !== $this->round || $exercises->readyAt($lesson, $this->round, $this->slot->position) !== null) {
            return;
        }

        try {
            $exercise = $this->slot->type === ExerciseType::Reading
                ? $provideReadingExercise->execute($lesson, $this->slot)
                : $generateExercise->execute($lesson, $this->slot);
        } catch (InvalidLlmResponseException $exception) {
            Log::info('Generated teaching exercise discarded.', ['attempt' => $this->attempt, 'problem' => $exception->getMessage()]);
            $this->tryAgain($lesson, $lessons, $exception->getMessage());

            return;
        }

        if (! $exercise instanceof Exercise || $exercise->status === ExerciseStatus::Rejected) {
            $this->tryAgain($lesson, $lessons, $exercise?->rejection_reason ?? 'The reading exercise was rejected.');
        }
    }

    private function tryAgain(Lesson $lesson, LessonRepository $lessons, string $lastProblem): void
    {
        if ($this->attempt < (int) config('teaching.max_generation_attempts')) {
            self::dispatch($this->lessonId, $this->round, $this->slot, $this->attempt + 1);

            return;
        }

        $lessons->markPreparationFailed(
            $lesson,
            "Exercício {$this->slot->position} não passou nas checagens depois de {$this->attempt} tentativas. Último problema: {$lastProblem}",
        );
    }
}
