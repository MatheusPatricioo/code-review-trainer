<?php

declare(strict_types=1);

namespace App\Http\Controllers\Progress;

use App\Data\Dashboard;
use App\Data\DashboardFilter;
use App\Data\DomainPerformance;
use App\Data\TimelinePoint;
use App\Enums\Level;
use App\Enums\Track;
use App\Http\Controllers\Controller;
use App\Models\XpTransaction;
use App\Repositories\TrainingSettingsRepository;
use App\UseCases\Levels\BuildLevelProgress;
use App\UseCases\Profile\FindXpBar;
use App\UseCases\Profile\FindXpHistory;
use App\UseCases\Profile\PresentTitle;
use App\UseCases\Progress\BuildDashboard;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Evolution dashboard (spec, section 8.1 and screen 1).
 */
final class DashboardController extends Controller
{
    public function __invoke(
        Request $request,
        BuildDashboard $buildDashboard,
        BuildLevelProgress $buildLevelProgress,
        FindXpBar $findXpBar,
        FindXpHistory $findXpHistory,
        PresentTitle $presentTitle,
        TrainingSettingsRepository $settings,
    ): View {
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

        $dashboard = $buildDashboard->execute($filter);

        return view('dashboard.index', [
            'dashboard' => $dashboard,
            'levelProgress' => $buildLevelProgress->execute(),
            'charts' => $this->charts($dashboard),
            'xpBar' => $findXpBar->execute(),
            'xpHistory' => array_map(fn (XpTransaction $transaction): array => [
                'label' => $transaction->created_at->format('d/m H:i'),
                'balance' => $transaction->balance_after,
            ], $findXpHistory->execute()),
            'title' => $presentTitle->execute(),
            'tracks' => Track::cases(),
            'levels' => Level::ofTrack($filter->track),
            'domains' => array_keys(config('domains.'.$filter->track->value, [])),
            'periods' => DashboardFilter::PERIODS_IN_DAYS,
        ]);
    }

    /**
     * The series the charts draw, in the shape the page script reads.
     *
     * @return array{timeline: array{labels: list<string>, scores: list<float>, movingAverages: list<float>, speedRatios: list<float>, detectionRates: list<float|null>, falsePositives: list<int>}, domains: array{labels: list<string>, averageScores: list<float>}}
     */
    private function charts(Dashboard $dashboard): array
    {
        $timeline = $dashboard->timeline;

        return [
            'timeline' => [
                'labels' => array_map(fn (TimelinePoint $point): string => $point->evaluatedAt->format('d/m H:i'), $timeline),
                'scores' => array_map(fn (TimelinePoint $point): float => $point->score, $timeline),
                'movingAverages' => array_map(fn (TimelinePoint $point): float => $point->movingAverage, $timeline),
                'speedRatios' => array_map(fn (TimelinePoint $point): float => $point->speedRatio, $timeline),
                'detectionRates' => array_map(fn (TimelinePoint $point): ?float => $point->detectionRate === null ? null : round($point->detectionRate * 100, 1), $timeline),
                'falsePositives' => array_map(fn (TimelinePoint $point): int => $point->falsePositiveCount, $timeline),
            ],
            'domains' => [
                'labels' => array_map(fn (DomainPerformance $performance): string => $performance->domain, $dashboard->domainPerformances),
                'averageScores' => array_map(fn (DomainPerformance $performance): float => $performance->averageScore, $dashboard->domainPerformances),
            ],
        ];
    }
}
