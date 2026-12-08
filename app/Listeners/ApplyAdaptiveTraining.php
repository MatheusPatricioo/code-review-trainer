<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\ReviewEvaluated;
use App\UseCases\Levels\AdjustDifficultyAfterReview;
use App\UseCases\Levels\EvaluateLevelAfterReview;

/**
 * Recommended mode: first the difficulty inside the level, then the level itself (a demotion watch lowers the difficulty
 * again, so the order matters).
 */
final class ApplyAdaptiveTraining
{
    public function __construct(
        private readonly AdjustDifficultyAfterReview $adjustDifficulty,
        private readonly EvaluateLevelAfterReview $evaluateLevel,
    ) {}

    public function handle(ReviewEvaluated $event): void
    {
        $this->adjustDifficulty->execute($event->review);
        $this->evaluateLevel->execute($event->review);
    }
}
