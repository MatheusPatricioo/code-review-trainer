<?php

declare(strict_types=1);

namespace App\UseCases\Progress;

use App\Models\Lesson;
use App\Repositories\TopicProgressRepository;

/**
 * A mastered lesson (spec, section 7) masters its topic on the progress.
 */
final class MarkTopicMastered
{
    public function __construct(private readonly TopicProgressRepository $repository) {}

    public function execute(Lesson $lesson): void
    {
        $progress = $this->repository->findOrNew($lesson->track, $lesson->level, $lesson->domain, $lesson->topic);
        $progress->mastered = true;

        $this->repository->save($progress);
    }
}
