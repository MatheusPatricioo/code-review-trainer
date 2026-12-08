<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Exceptions\InvalidLlmResponseException;
use App\Models\Lesson;
use App\Repositories\LessonRepository;
use App\UseCases\Teaching\ExplainLessonConcept;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/**
 * Writes the explanation (or the reinforcement) of the current round in the queue, after the mistake summary.
 */
final class ExplainLessonConceptJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    public int $backoff = 30;

    public function __construct(public readonly int $lessonId) {}

    public function handle(ExplainLessonConcept $explain, LessonRepository $lessons): void
    {
        $lesson = Lesson::query()->find($this->lessonId);

        if ($lesson === null || $lesson->isCurrentRoundExplained()) {
            return;
        }

        try {
            $explain->execute($lesson);
        } catch (InvalidLlmResponseException $exception) {
            $lessons->markPreparationFailed($lesson, $exception->getMessage());
        }
    }

    public function failed(Throwable $exception): void
    {
        $lesson = Lesson::query()->find($this->lessonId);

        if ($lesson !== null) {
            app(LessonRepository::class)->markPreparationFailed($lesson, $exception->getMessage());
        }
    }
}
