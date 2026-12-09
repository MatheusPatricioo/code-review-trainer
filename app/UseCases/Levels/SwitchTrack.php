<?php

declare(strict_types=1);

namespace App\UseCases\Levels;

use App\Enums\Track;
use App\Repositories\TrainingSettingsRepository;

/**
 * Chooses the active track (spec, section 4.2). Each track keeps its own level, difficulty, focus and level criteria.
 */
final class SwitchTrack
{
    public function __construct(private readonly TrainingSettingsRepository $settings) {}

    public function execute(Track $track): void
    {
        $this->settings->switchTrack($this->settings->current(), $track);
    }
}
