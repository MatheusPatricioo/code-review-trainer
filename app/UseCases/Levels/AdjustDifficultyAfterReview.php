<?php

declare(strict_types=1);

namespace App\UseCases\Levels;

use App\Models\Review;
use App\Repositories\TrainingSettingsRepository;
use App\Services\Levels\DifficultyAdjuster;

/**
 * In the recommended mode, a review of my current level moves the difficulty inside the level (spec, section 4.3).
 * The manual mode keeps the difficulty I chose.
 */
final class AdjustDifficultyAfterReview
{
    public function __construct(
        private readonly TrainingSettingsRepository $settings,
        private readonly DifficultyAdjuster $adjuster,
    ) {}

    public function execute(Review $review): void
    {
        $settings = $this->settings->current();
        $pullRequest = $review->pullRequest;

        if (! $settings->isRecommended() || $pullRequest->track !== $settings->track || $pullRequest->level !== $settings->currentLevel()) {
            return;
        }

        $this->settings->saveDifficulty($settings, $this->adjuster->afterReview($settings->difficultyState(), (bool) $review->passed));
    }
}
