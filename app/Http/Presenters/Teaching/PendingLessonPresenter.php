<?php

declare(strict_types=1);

namespace App\Http\Presenters\Teaching;

use App\Repositories\LessonRepository;
use App\Repositories\TrainingSettingsRepository;

/**
 * The lesson that stands between me and the next pull request, so the pages with "Novo PR" can say so before the
 * button sends me to it. Only reads: starting the lesson stays with FindPendingLesson.
 */
final class PendingLessonPresenter
{
    public function __construct(
        private readonly LessonRepository $lessons,
        private readonly TrainingSettingsRepository $settings,
    ) {}

    /**
     * @return array{topic: string, url: string, started: bool}|null
     */
    public function present(): ?array
    {
        $track = $this->settings->current()->track;
        $lesson = $this->lessons->inProgress($track);

        if ($lesson !== null) {
            return ['topic' => $lesson->topic, 'url' => route('lessons.show', $lesson), 'started' => true];
        }

        $review = $this->lessons->oldestReviewNeedingLesson($track);

        return $review === null ? null : ['topic' => $review->pullRequest->topic, 'url' => route('reviews.show', $review), 'started' => false];
    }
}
