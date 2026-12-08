<?php

declare(strict_types=1);

namespace App\UseCases\Teaching;

use App\Models\Lesson;
use App\Repositories\LessonRepository;

/**
 * Not mastered yet (spec, section 7, item 8): a new round with a summary of what I still get wrong,
 * a reinforcement of the explanation and more exercises.
 */
final class StartNextRound
{
    public function __construct(
        private readonly LessonRepository $lessons,
        private readonly PrepareLessonRound $prepareRound,
    ) {}

    public function execute(Lesson $lesson): void
    {
        $this->lessons->startNextRound($lesson);
        $this->prepareRound->execute($lesson->fresh());
    }
}
