<?php

declare(strict_types=1);

namespace App\UseCases\Placement;

use App\Enums\Level;
use App\Enums\LevelChangeReason;
use App\Enums\PlacementStatus;
use App\Models\PlacementTest;
use App\Repositories\LevelChangeRepository;
use App\Repositories\PlacementTestRepository;
use App\Repositories\TrainingSettingsRepository;

/**
 * Skipping the placement of the active track (spec, sections 4.0 and 4.4): I choose where to start, at the lightest
 * difficulty. The reading level is not a settings level: the settings go to dev_1 and the placement records "reading".
 */
final class SkipPlacement
{
    public function __construct(
        private readonly PlacementTestRepository $placements,
        private readonly TrainingSettingsRepository $settings,
        private readonly LevelChangeRepository $levelChanges,
    ) {}

    public function execute(Level $startingLevel): PlacementTest
    {
        $settings = $this->settings->current();
        $previousLevel = $settings->currentLevel();
        $difficulty = (int) config('training.difficulty.min');

        $test = $this->placements->create($settings->track, PlacementStatus::Skipped);
        $test->update(['starting_level' => $startingLevel, 'starting_difficulty' => $difficulty, 'completed_at' => now()]);

        $this->settings->changeLevel($settings, $startingLevel->hasPullRequests() ? $startingLevel : Level::Dev1, $difficulty);
        $this->levelChanges->create($settings->track, $previousLevel, $startingLevel, LevelChangeReason::Placement, [
            'placement_test_id' => $test->id,
            'skipped' => true,
        ]);

        return $test;
    }
}
