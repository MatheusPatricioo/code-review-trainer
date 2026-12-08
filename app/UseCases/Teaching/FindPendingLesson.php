<?php

declare(strict_types=1);

namespace App\UseCases\Teaching;

use App\Models\Lesson;
use App\Repositories\LessonRepository;

/**
 * The lesson is mandatory: while one is in progress, or a failed review waits for its lesson,
 * the normal training waits too. Returns that lesson (starting it when needed), or null when I am free to go on.
 */
final class FindPendingLesson
{
    public function __construct(
        private readonly LessonRepository $lessons,
        private readonly StartLesson $startLesson,
    ) {}

    public function execute(): ?Lesson
    {
        $inProgress = $this->lessons->inProgress();

        if ($inProgress !== null) {
            return $inProgress;
        }

        $review = $this->lessons->oldestReviewNeedingLesson();

        return $review === null ? null : $this->startLesson->execute($review);
    }
}
