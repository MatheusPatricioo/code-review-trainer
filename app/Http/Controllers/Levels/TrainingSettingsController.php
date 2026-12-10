<?php

declare(strict_types=1);

namespace App\Http\Controllers\Levels;

use App\Enums\Level;
use App\Enums\Track;
use App\Enums\TrainingMode;
use App\Http\Controllers\Controller;
use App\Http\Presenters\Levels\SettingsPagePresenter;
use App\Repositories\TrainingSettingsRepository;
use App\UseCases\Levels\SwitchTrack;
use App\UseCases\Levels\UpdateTrainingSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Settings (screen 11): active track, mode, level, difficulty and focus domains. Levels and domains are the ones of the
 * active track.
 */
final class TrainingSettingsController extends Controller
{
    public function edit(TrainingSettingsRepository $repository, SettingsPagePresenter $presenter): Response
    {
        return Inertia::render('Levels/Settings', $presenter->present($repository->current()));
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

    public function updateGitMode(Request $request, TrainingSettingsRepository $repository): RedirectResponse
    {
        $validated = $request->validate([
            'enabled' => ['required', 'boolean'],
            'provider' => ['required', Rule::in(['github', 'gitlab'])],
            // owner/repository or group/subgroup/project, never a URL.
            'repository' => ['required', 'string', 'max:255', 'regex:#^[\w.-]+(/[\w.-]+)+$#'],
        ], ['repository.regex' => 'Use o formato dono/repositório, sem o endereço do site.']);

        if ($request->boolean('enabled') && (string) config('git.token') === '') {
            throw ValidationException::withMessages(['enabled' => 'Defina GIT_TOKEN no .env antes de ligar o modo Git.']);
        }

        $repository->updateGitMode($repository->current(), $request->boolean('enabled'), $validated['provider'], $validated['repository']);

        return redirect()->route('settings.edit')->with('status', 'Modo Git salvo.');
    }
}
