<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Data\TrainingOutcome;
use App\Events\ConceptAnswerEvaluated;
use App\Events\ReviewEvaluated;
use App\Repositories\LevelExamRepository;
use App\UseCases\Levels\AdjustDifficultyAfterTraining;
use App\UseCases\Levels\EvaluateLevelAfterTraining;

/**
 * Recommended mode: first the difficulty inside the level, then the level itself (a demotion watch lowers the difficulty
 * again, so the order matters). Reviews and concept answers both count; level exam reviews move neither (feature 7 decisions).
 */
final class ApplyAdaptiveTraining
{
    public function __construct(
        private readonly AdjustDifficultyAfterTraining $adjustDifficulty,
        private readonly EvaluateLevelAfterTraining $evaluateLevel,
        private readonly LevelExamRepository $exams,
    ) {}

    public function handle(ReviewEvaluated|ConceptAnswerEvaluated $event): void
    {
        if ($event instanceof ReviewEvaluated && $this->exams->isExamPullRequest($event->review->pull_request_id)) {
            return;
        }

        $outcome = $event instanceof ReviewEvaluated
            ? TrainingOutcome::fromReview($event->review)
            : TrainingOutcome::fromConceptAnswer($event->answer);

        $this->adjustDifficulty->execute($outcome);
        $this->evaluateLevel->execute($outcome);
    }
}
