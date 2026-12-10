<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Data\DifficultyState;
use App\Enums\DemotionReason;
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
            'difficulty_streak' => 0,
            'focus_domains' => [],
            'track_states' => [],
            'git_enabled' => false,
        ]);
    }

    /**
     * @param  list<string>  $focusDomains
     */
    public function update(TrainingSettings $settings, TrainingMode $mode, Level $level, int $difficulty, array $focusDomains): void
    {
        $levelChanged = $settings->currentLevel() !== $level;

        $settings->update([
            'mode' => $mode,
            'levels' => [...$settings->levels, $settings->track->value => $level->value],
            'difficulty' => $difficulty,
            'difficulty_streak' => 0,
            'focus_domains' => $focusDomains,
            ...($levelChanged ? $this->newLevelStart() : []),
        ]);
    }

    /**
     * @param  list<string>  $focusDomains
     */
    public function changeFocus(TrainingSettings $settings, array $focusDomains): void
    {
        $settings->update(['focus_domains' => $focusDomains]);
    }

    /**
     * Moves the active track to another level: the criteria start counting again and any demotion watch ends.
     */
    public function changeLevel(TrainingSettings $settings, Level $level, int $difficulty): void
    {
        $settings->update([
            'levels' => [...$settings->levels, $settings->track->value => $level->value],
            'difficulty' => $difficulty,
            'difficulty_streak' => 0,
            ...$this->newLevelStart(),
        ]);
    }

    /**
     * Moves any track to another level. The active track changes right away; another track keeps the new level and
     * starting state for when I switch to it (a placement can finish after I switched tracks).
     */
    public function changeLevelOf(TrainingSettings $settings, Track $track, Level $level, int $difficulty): void
    {
        if ($settings->track === $track) {
            $this->changeLevel($settings, $level, $difficulty);

            return;
        }

        $settings->update([
            'levels' => [...$settings->levels, $track->value => $level->value],
            'track_states' => [...$settings->track_states, $track->value => [
                ...($settings->track_states[$track->value] ?? $this->firstTrackState()),
                'difficulty' => $difficulty,
                'difficulty_streak' => 0,
                'level_started_at' => now()->toIso8601String(),
                'demotion_watch_reason' => null,
                'demotion_watch_reviews' => 0,
            ]],
        ]);
    }

    /**
     * A demotion criterion holds: the difficulty goes to the minimum first and the watch starts.
     */
    public function startDemotionWatch(TrainingSettings $settings, DemotionReason $reason, int $minDifficulty): void
    {
        $settings->update([
            'difficulty' => $minDifficulty,
            'difficulty_streak' => 0,
            'demotion_watch_reason' => $reason,
            'demotion_watch_reviews' => 0,
        ]);
    }

    public function countDemotionWatchReview(TrainingSettings $settings): void
    {
        $settings->update(['demotion_watch_reviews' => $settings->demotion_watch_reviews + 1]);
    }

    public function endDemotionWatch(TrainingSettings $settings): void
    {
        $settings->update(['demotion_watch_reason' => null, 'demotion_watch_reviews' => 0]);
    }

    /**
     * @return array<string, mixed>
     */
    private function newLevelStart(): array
    {
        return ['level_started_at' => now(), 'demotion_watch_reason' => null, 'demotion_watch_reviews' => 0];
    }

    /**
     * Makes another track the active one: the progress of the current track is saved and the progress of the other one
     * comes back (or starts from the defaults the first time).
     */
    public function switchTrack(TrainingSettings $settings, Track $track): void
    {
        if ($settings->track === $track) {
            return;
        }

        $states = [...$settings->track_states, $settings->track->value => $this->activeTrackState($settings)];

        $settings->update([
            'track' => $track,
            'levels' => [...$settings->levels, $track->value => $settings->levelOf($track)->value],
            ...($states[$track->value] ?? $this->firstTrackState()),
            'track_states' => array_diff_key($states, [$track->value => true]),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function activeTrackState(TrainingSettings $settings): array
    {
        return [
            'difficulty' => $settings->difficulty,
            // A record created in this request lacks the database defaults of these columns.
            'difficulty_streak' => (int) $settings->difficulty_streak,
            'focus_domains' => $settings->focus_domains,
            'level_started_at' => $settings->level_started_at?->toIso8601String(),
            'demotion_watch_reason' => $settings->demotion_watch_reason?->value,
            'demotion_watch_reviews' => (int) $settings->demotion_watch_reviews,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function firstTrackState(): array
    {
        return [
            'difficulty' => (int) config('training.defaults.difficulty'),
            'difficulty_streak' => 0,
            'focus_domains' => [],
            'level_started_at' => null,
            'demotion_watch_reason' => null,
            'demotion_watch_reviews' => 0,
        ];
    }

    public function saveDifficulty(TrainingSettings $settings, DifficultyState $state): void
    {
        $settings->update(['difficulty' => $state->difficulty, 'difficulty_streak' => $state->streak]);
    }

    public function updateGitMode(TrainingSettings $settings, bool $enabled, string $provider, string $repository): void
    {
        $settings->update(['git_enabled' => $enabled, 'git_provider' => $provider, 'git_repository' => $repository]);
    }
}
