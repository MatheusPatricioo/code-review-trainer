<?php

declare(strict_types=1);

namespace App\UseCases\Progress;

use App\Models\Lesson;
use App\Repositories\TopicProgressRepository;
use App\Services\Progress\SpacedRepetitionScheduler;

/**
 * A mastered lesson (spec, section 7) masters its topic, which comes back for review after the first interval (section 8.5).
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
        $progress->applySchedule($this->scheduler->afterMastery(now()->toImmutable()));

        $this->repository->save($progress);
    }
}
