<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\Level;
use App\Enums\Track;
use App\Enums\TrainingMode;
use App\Models\TrainingSettings;

final class TrainingSettingsRepository
{
    /**
     * The only settings record, created from config/training.php the first time.
     */
    public function current(): TrainingSettings
    {
        $settings = TrainingSettings::query()->oldest('id')->first();

        if ($settings !== null) {
            return $settings;
        }

        $defaults = config('training.defaults');

        return TrainingSettings::query()->create([
            'track' => Track::Main,
            'mode' => TrainingMode::from((string) $defaults['mode']),
            'levels' => [Track::Main->value => (string) $defaults['level']],
            'difficulty' => (int) $defaults['difficulty'],
            'focus_domains' => [],
        ]);
    }

    /**
     * @param  list<string>  $focusDomains
     */
    public function update(TrainingSettings $settings, TrainingMode $mode, Level $level, int $difficulty, array $focusDomains): void
    {
        $settings->update([
            'mode' => $mode,
            'levels' => [...$settings->levels, $settings->track->value => $level->value],
            'difficulty' => $difficulty,
            'focus_domains' => $focusDomains,
        ]);
    }
}
