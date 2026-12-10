<?php

declare(strict_types=1);

namespace App\UseCases\Progress;

use App\Models\Lesson;
use App\Repositories\TopicProgressRepository;
use App\Services\Progress\SpacedRepetitionScheduler;

/**
 * A mastered lesson (spec, section 7) masters its topic; its reviews keep the schedule the failed review started (feature 13).
 */
final class MarkTopicMastered
{
    public function __construct(
        private readonly TopicProgressRepository $repository,
        private readonly SpacedRepetitionScheduler $scheduler,
    ) {}

    public function execute(Lesson $lesson): void
    {
        $progress = $this->repository->findOrNew($lesson->track, $lesson->level, $lesson->domain, $lesson->topic);
        $progress->applySchedule($this->scheduler->afterMastery($progress->schedule()));

        $this->repository->save($progress);
    }
}
