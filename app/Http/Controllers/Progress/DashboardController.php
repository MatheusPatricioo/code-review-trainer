<?php

declare(strict_types=1);

namespace App\Http\Controllers\Progress;

use App\Data\DashboardFilter;
use App\Enums\Level;
use App\Enums\Track;
use App\Http\Controllers\Controller;
use App\Http\Presenters\Progress\DashboardPagePresenter;
use App\Repositories\TrainingSettingsRepository;
use App\UseCases\Levels\BuildLevelProgress;
use App\UseCases\Profile\FindXpHistory;
use App\UseCases\Progress\BuildDashboard;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Evolution dashboard (spec, section 8.1 and screen 1).
 */
final class DashboardController extends Controller
{
    public function __invoke(
        Request $request,
        BuildDashboard $buildDashboard,
        BuildLevelProgress $buildLevelProgress,
        FindXpHistory $findXpHistory,
        TrainingSettingsRepository $settings,
        DashboardPagePresenter $presenter,
    ): Response {
        $validated = $request->validate([
            'track' => ['nullable', Rule::enum(Track::class)],
            'level' => ['nullable', Rule::enum(Level::class)],
            'domain' => ['nullable', 'string', 'max:100'],
            'period' => ['nullable', Rule::in(array_map(strval(...), DashboardFilter::PERIODS_IN_DAYS))],
        ]);

        $filter = new DashboardFilter(
            Track::from($validated['track'] ?? $settings->current()->track->value),
            isset($validated['level']) ? Level::from($validated['level']) : null,
            $validated['domain'] ?? null,
            isset($validated['period']) ? (int) $validated['period'] : null,
        );

        return Inertia::render('Progress/Dashboard', $presenter->present(
            $buildDashboard->execute($filter),
            $buildLevelProgress->execute(),
            $findXpHistory->execute(),
        ));
    }
}
