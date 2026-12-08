<?php

declare(strict_types=1);

namespace App\UseCases\Profile;

use App\Data\TrackPosition;
use App\Enums\Level;
use App\Enums\Track;
use App\Repositories\LevelChangeRepository;
use App\Repositories\ReadingExerciseRepository;
use App\Repositories\TrainingSettingsRepository;
use Carbon\CarbonImmutable;

/**
 * My position in the main track. The settings only hold levels with pull requests, so the reading level comes from the
 * placement: placed in reading, I stay there until I pass the reading exam or choose another level in the settings.
 */
final class FindTrackPosition
{
    public function __construct(
        private readonly TrainingSettingsRepository $settings,
        private readonly LevelChangeRepository $levelChanges,
        private readonly ReadingExerciseRepository $readingExercises,
    ) {}

    public function execute(): TrackPosition
    {
        $settings = $this->settings->current();

        if ($this->placedInReading($settings->level_started_at?->toImmutable())) {
            return new TrackPosition(Level::Reading, (int) config('training.difficulty.min'));
        }

        return new TrackPosition($settings->currentLevel(), $settings->difficulty);
    }

    private function placedInReading(?CarbonImmutable $levelStartedAt): bool
    {
        $placement = $this->levelChanges->latestPlacement(Track::Main);

        if ($placement === null || $placement->to_level !== Level::Reading) {
            return false;
        }

        $passage = $this->readingExercises->latestPassage();
        $passedAfterPlacement = $passage !== null && $passage->created_at->greaterThanOrEqualTo($placement->created_at);
        $levelChangedAfterPlacement = $levelStartedAt !== null && $levelStartedAt->greaterThan($placement->created_at);

        return ! $passedAfterPlacement && ! $levelChangedAfterPlacement;
    }
}
