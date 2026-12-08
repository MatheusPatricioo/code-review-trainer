<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Exceptions\InvalidLlmResponseException;
use App\Models\Lesson;
use App\Repositories\LessonRepository;
use App\Repositories\MistakeSummaryRepository;
use App\UseCases\Teaching\SummarizeLessonMistake;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/**
 * Writes the mistake summary of the current round in the queue, then hands over to the explanation. An unavailable model fails the job so it runs again;
 * an invalid answer (already retried once) or the last failed try is kept as the lesson's preparation error.
 */
final class SummarizeLessonMistakeJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    public int $backoff = 30;

    public function __construct(public readonly int $lessonId) {}

    public function handle(SummarizeLessonMistake $summarize, MistakeSummaryRepository $summaries, LessonRepository $lessons): void
    {
        $lesson = Lesson::query()->find($this->lessonId);

        if ($lesson === null || $summaries->forRound($lesson, $lesson->round) !== null) {
            return;
        }

        try {
            $summarize->execute($lesson);
        } catch (InvalidLlmResponseException $exception) {
            $lessons->markPreparationFailed($lesson, $exception->getMessage());

            return;
        }

        ExplainLessonConceptJob::dispatch($lesson->id);
    }

    public function failed(Throwable $exception): void
    {
        $lesson = Lesson::query()->find($this->lessonId);

        if ($lesson !== null) {
            app(LessonRepository::class)->markPreparationFailed($lesson, $exception->getMessage());
        }
    }
}
