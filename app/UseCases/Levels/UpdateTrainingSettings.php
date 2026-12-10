<?php

declare(strict_types=1);

namespace App\UseCases\Levels;

use App\Enums\Level;
use App\Enums\LevelChangeReason;
use App\Enums\TrainingMode;
use App\Repositories\LevelChangeRepository;
use App\Repositories\TrainingSettingsRepository;

/**
 * Saves the settings page: I may start straight at any level, in either mode (spec, section 4.3).
 */
final class UpdateTrainingSettings
{
    public function __construct(
        private readonly TrainingSettingsRepository $repository,
        private readonly LevelChangeRepository $levelChanges,
    ) {}

    /**
     * @param  list<string>  $focusDomains
     */
    public function execute(TrainingMode $mode, Level $level, int $difficulty, array $focusDomains): void
    {
        $settings = $this->repository->current();
        $previousLevel = $settings->currentLevel();

        $this->repository->update($settings, $mode, $level, $difficulty, array_values(array_unique($focusDomains)));

        // In the history too, so the level changes shown on the dashboard always end at the current level.
        if ($level !== $previousLevel) {
            $this->levelChanges->create($settings->track, $previousLevel, $level, LevelChangeReason::Manual, []);
        }
    }
}
