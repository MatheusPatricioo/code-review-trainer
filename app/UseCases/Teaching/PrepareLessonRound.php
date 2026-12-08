<?php

declare(strict_types=1);

namespace App\UseCases\Teaching;

use App\Jobs\SummarizeLessonMistakeJob;
use App\Models\Lesson;
use App\Repositories\LessonRepository;

/**
 * Prepares the current round of a lesson in the queue, starting with the mistake summary.
 * Also used by "Tentar de novo" after a preparation error.
 */
final class PrepareLessonRound
{
    public function __construct(private readonly LessonRepository $lessons) {}

    public function execute(Lesson $lesson): void
    {
        $this->lessons->clearPreparationError($lesson);

        SummarizeLessonMistakeJob::dispatch($lesson->id);
    }
}
