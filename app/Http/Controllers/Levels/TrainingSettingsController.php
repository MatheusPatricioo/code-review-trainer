<?php

declare(strict_types=1);

namespace App\Http\Controllers\Levels;

use App\Enums\Level;
use App\Enums\Track;
use App\Enums\TrainingMode;
use App\Http\Controllers\Controller;
use App\Repositories\TrainingSettingsRepository;
use App\Repositories\UserProfileRepository;
use App\UseCases\Levels\SwitchTrack;
use App\UseCases\Levels\UpdateTrainingSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Settings (screen 11): active track, mode, level, difficulty and focus domains. Levels and domains are the ones of the
 * active track.
 */
final class TrainingSettingsController extends Controller
{
    public function edit(TrainingSettingsRepository $repository, UserProfileRepository $profiles): View
    {
        $settings = $repository->current();

        return view('settings.edit', [
            'settings' => $settings,
            'profile' => $profiles->current(),
            'tracks' => Track::cases(),
            'modes' => TrainingMode::cases(),
            'levels' => $settings->track->levelsWithPullRequests(),
            'domains' => $settings->track->domains(),
            'difficulty' => config('training.difficulty'),
        ]);
    }

    public function update(Request $request, UpdateTrainingSettings $updateTrainingSettings, TrainingSettingsRepository $repository): RedirectResponse
    {
        $difficulty = config('training.difficulty');
        $track = $repository->current()->track;

        $validated = $request->validate([
            'mode' => ['required', Rule::enum(TrainingMode::class)],
            'level' => ['required', Rule::in(array_map(fn (Level $level): string => $level->value, $track->levelsWithPullRequests()))],
            'difficulty' => ['required', 'integer', 'between:'.$difficulty['min'].','.$difficulty['max']],
            'focus_domains' => ['nullable', 'array'],
            'focus_domains.*' => ['string', Rule::in($track->domains())],
        ]);

        $updateTrainingSettings->execute(
            TrainingMode::from($validated['mode']),
            Level::from($validated['level']),
            (int) $validated['difficulty'],
            array_values($validated['focus_domains'] ?? []),
        );

        return redirect()->route('settings.edit')->with('status', 'Configurações salvas.');
    }

    public function switchTrack(Request $request, SwitchTrack $switchTrack): RedirectResponse
    {
        $validated = $request->validate(['track' => ['required', Rule::enum(Track::class)]]);

        $switchTrack->execute(Track::from($validated['track']));

        return back()->with('status', 'Trilha trocada.');
    }
}
