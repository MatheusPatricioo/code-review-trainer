<?php

declare(strict_types=1);

namespace App\Http\Presenters\Levels;

use App\Enums\Level;
use App\Enums\Track;
use App\Enums\TrainingMode;
use App\Models\TrainingSettings;

/**
 * The props of the settings page (screen 11): the current settings and the choices of the active track.
 * The theme comes from the shared "player".
 */
final class SettingsPagePresenter
{
    /**
     * @return array<string, mixed>
     */
    public function present(TrainingSettings $settings): array
    {
        $track = $settings->track;

        return [
            'settings' => [
                'track' => $track->value,
                'mode' => $settings->mode->value,
                'level' => $settings->currentLevel()->value,
                'difficulty' => $settings->difficulty,
                'focusDomains' => $settings->focus_domains,
            ],
            'options' => [
                'tracks' => array_map(fn (Track $option): array => ['value' => $option->value, 'label' => $option->label()], Track::cases()),
                'modes' => array_map(fn (TrainingMode $mode): array => [
                    'value' => $mode->value,
                    ...$this->modeTexts($mode),
                ], [TrainingMode::Recommended, TrainingMode::Manual]),
                'levels' => array_map(fn (Level $level): array => ['value' => $level->value, 'label' => $level->label()], $track->levelsWithPullRequests()),
                'domains' => array_map(strval(...), $track->domains()),
                'difficulty' => [
                    'min' => (int) config('training.difficulty.min'),
                    'max' => (int) config('training.difficulty.max'),
                ],
            ],
            'git' => [
                'enabled' => $settings->git_enabled,
                'provider' => $settings->git_provider ?? (string) config('git.provider'),
                'repository' => $settings->git_repository ?? (string) config('git.repository'),
                'hasToken' => (string) config('git.token') !== '',
            ],
            'urls' => [
                'update' => route('settings.update'),
                'git' => route('settings.git'),
                'switchTrack' => route('settings.track'),
                'theme' => route('profile.theme'),
                'placement' => route('placement.index'),
                'deleteTechnicalList' => route('placement.technical-lists.destroy'),
            ],
        ];
    }

    /**
     * @return array{label: string, description: string}
     */
    private function modeTexts(TrainingMode $mode): array
    {
        return match ($mode) {
            TrainingMode::Recommended => ['label' => 'Recomendado', 'description' => 'A dificuldade e o nível se ajustam sozinhos.'],
            TrainingMode::Manual => ['label' => 'Manual', 'description' => 'O nível e a dificuldade ficam como você escolher.'],
        };
    }
}
