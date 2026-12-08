<?php

declare(strict_types=1);

namespace App\Http\Controllers\Levels;

use App\Enums\Level;
use App\Enums\TrainingMode;
use App\Http\Controllers\Controller;
use App\Repositories\TrainingSettingsRepository;
use App\Repositories\UserProfileRepository;
use App\UseCases\Levels\UpdateTrainingSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Settings (screen 11): mode, level, difficulty and focus domains. Only the main track for now (the AI track is feature 9).
 */
final class TrainingSettingsController extends Controller
{
    public function edit(TrainingSettingsRepository $repository, UserProfileRepository $profiles): View
    {
        return view('settings.edit', [
            'settings' => $repository->current(),
            'profile' => $profiles->current(),
            'modes' => TrainingMode::cases(),
            'levels' => $this->levelsWithPullRequests(),
            'domains' => array_keys(config('domains.main')),
            'difficulty' => config('training.difficulty'),
        ]);
    }

    public function update(Request $request, UpdateTrainingSettings $updateTrainingSettings): RedirectResponse
    {
        $difficulty = config('training.difficulty');

        $validated = $request->validate([
            'mode' => ['required', Rule::enum(TrainingMode::class)],
            'level' => ['required', Rule::in(array_map(fn (Level $level): string => $level->value, $this->levelsWithPullRequests()))],
            'difficulty' => ['required', 'integer', 'between:'.$difficulty['min'].','.$difficulty['max']],
            'focus_domains' => ['nullable', 'array'],
            'focus_domains.*' => ['string', Rule::in(array_keys(config('domains.main')))],
        ]);

        $updateTrainingSettings->execute(
            TrainingMode::from($validated['mode']),
            Level::from($validated['level']),
            (int) $validated['difficulty'],
            array_values($validated['focus_domains'] ?? []),
        );

        return redirect()->route('settings.edit')->with('status', 'Configurações salvas.');
    }

    /**
     * @return list<Level>
     */
    private function levelsWithPullRequests(): array
    {
        return array_values(array_filter(Level::cases(), fn (Level $level): bool => $level->hasPullRequests()));
    }
}
