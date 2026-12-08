<?php

declare(strict_types=1);

namespace App\UseCases\Teaching;

use App\Enums\LessonRoundState;
use App\Models\Lesson;
use App\Repositories\ExerciseRepository;
use App\Services\Teaching\MasteryEvaluator;

/**
 * Whether the current round is still going on, mastered or not mastered (rule in PHP: MasteryEvaluator).
 */
final class EvaluateLessonRound
{
    public function __construct(
        private readonly ExerciseRepository $exercises,
        private readonly MasteryEvaluator $masteryEvaluator,
    ) {}

    public function execute(Lesson $lesson): LessonRoundState
    {
        $results = $this->exercises->finishedRoundResults($lesson, $lesson->round);

        return match (true) {
            $results === null => LessonRoundState::Practicing,
            $this->masteryEvaluator->isMastered($results) => LessonRoundState::Mastered,
            default => LessonRoundState::NotMastered,
        };
    }
}
