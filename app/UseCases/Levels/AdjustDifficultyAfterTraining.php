<?php

declare(strict_types=1);

namespace App\UseCases\Levels;

use App\Data\TrainingOutcome;
use App\Repositories\TrainingSettingsRepository;
use App\Services\Levels\DifficultyAdjuster;

/**
 * In the recommended mode, a result of my current track and level (a review or a concept answer) moves the difficulty
 * inside the level (spec, section 4.3). The manual mode keeps the difficulty I chose.
 */
final class AdjustDifficultyAfterTraining
{
    public function __construct(
        private readonly TrainingSettingsRepository $settings,
        private readonly DifficultyAdjuster $adjuster,
    ) {}

    public function execute(TrainingOutcome $outcome): void
    {
        $settings = $this->settings->current();

        if (! $settings->isRecommended() || $outcome->track !== $settings->track || $outcome->level !== $settings->currentLevel()) {
            return;
        }

        $this->settings->saveDifficulty($settings, $this->adjuster->afterReview($settings->difficultyState(), $outcome->passed));
    }
}
