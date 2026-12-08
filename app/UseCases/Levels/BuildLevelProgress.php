<?php

declare(strict_types=1);

namespace App\UseCases\Levels;

use App\Data\DashboardFilter;
use App\Data\LevelProgress;
use App\Repositories\LevelChangeRepository;
use App\Repositories\ReviewRepository;
use App\Repositories\TrainingSettingsRepository;
use App\Services\Levels\LevelEvaluator;

/**
 * The promotion criteria of my current level (only its reviews since entering it, exam reviews left out), the exam status
 * and the history of level changes, for the dashboard.
 */
final class BuildLevelProgress
{
    public function __construct(
        private readonly TrainingSettingsRepository $settings,
        private readonly ReviewRepository $reviews,
        private readonly LevelEvaluator $evaluator,
        private readonly FindLevelExamStatus $findExamStatus,
        private readonly LevelChangeRepository $levelChanges,
    ) {}

    public function execute(): LevelProgress
    {
        $settings = $this->settings->current();
        $records = $this->reviews->evaluatedRecords(
            new DashboardFilter($settings->track, $settings->currentLevel()),
            $settings->level_started_at?->toImmutable(),
            withExamReviews: false,
        );

        return new LevelProgress(
            $settings,
            $this->evaluator->promotionProgress($records),
            $this->findExamStatus->execute(),
            $this->levelChanges->latest($settings->track, 20),
        );
    }
}
