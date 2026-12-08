<?php

declare(strict_types=1);

namespace App\UseCases\Teaching;

use App\Jobs\ExplainLessonConceptJob;
use App\Jobs\SummarizeLessonMistakeJob;
use App\Models\Lesson;
use App\Repositories\LessonRepository;
use App\Repositories\MistakeSummaryRepository;

/**
 * Prepares the current round of a lesson in the queue: mistake summary, then explanation.
 * Also used by "Tentar de novo" after a preparation error: it goes on from the first missing piece.
 */
final class PrepareLessonRound
{
    public function __construct(
        private readonly LessonRepository $lessons,
        private readonly MistakeSummaryRepository $summaries,
    ) {}

    public function execute(Lesson $lesson): void
    {
        $this->lessons->clearPreparationError($lesson);

        if ($this->summaries->forRound($lesson, $lesson->round) === null) {
            SummarizeLessonMistakeJob::dispatch($lesson->id);

            return;
        }

        if (! $lesson->isCurrentRoundExplained()) {
            ExplainLessonConceptJob::dispatch($lesson->id);
        }
    }
}
