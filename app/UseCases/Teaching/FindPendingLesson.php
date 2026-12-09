<?php

declare(strict_types=1);

namespace App\UseCases\Teaching;

use App\Models\Lesson;
use App\Repositories\LessonRepository;
use App\Repositories\TrainingSettingsRepository;

/**
 * The lesson is mandatory: while one of the active track is in progress, or a failed review of that track waits for
 * its lesson, the normal training of the track waits too (each track keeps its own progress). Returns that lesson (starting it when needed), or null when I am free to go on.
 */
final class FindPendingLesson
{
    public function __construct(
        private readonly LessonRepository $lessons,
        private readonly StartLesson $startLesson,
        private readonly TrainingSettingsRepository $settings,
    ) {}

    public function execute(): ?Lesson
    {
        $track = $this->settings->current()->track;
        $inProgress = $this->lessons->inProgress($track);

        if ($inProgress !== null) {
            return $inProgress;
        }

        $review = $this->lessons->oldestReviewNeedingLesson($track);

        return $review === null ? null : $this->startLesson->execute($review);
    }
}
