<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\ReviewEvaluated;
use App\Repositories\LevelExamRepository;
use App\UseCases\Levels\AdjustDifficultyAfterReview;
use App\UseCases\Levels\EvaluateLevelAfterReview;

/**
 * Recommended mode: first the difficulty inside the level, then the level itself (a demotion watch lowers the difficulty
 * again, so the order matters). Level exam reviews move neither (feature 7 decisions).
 */
final class ApplyAdaptiveTraining
{
    public function __construct(
        private readonly AdjustDifficultyAfterReview $adjustDifficulty,
        private readonly EvaluateLevelAfterReview $evaluateLevel,
        private readonly LevelExamRepository $exams,
    ) {}

    public function handle(ReviewEvaluated $event): void
    {
        if ($this->exams->isExamPullRequest($event->review->pull_request_id)) {
            return;
        }

        $this->adjustDifficulty->execute($event->review);
        $this->evaluateLevel->execute($event->review);
    }
}
