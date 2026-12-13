<?php

declare(strict_types=1);

namespace App\Http\Presenters\Progress;

use App\Data\CriterionProgress;
use App\Data\Dashboard;
use App\Data\DashboardFilter;
use App\Data\DomainPerformance;
use App\Data\LevelProgress;
use App\Data\TimelinePoint;
use App\Data\TopicStanding;
use App\Enums\ExamAvailability;
use App\Enums\ExerciseFormat;
use App\Enums\Level;
use App\Enums\PromotionCriterion;
use App\Enums\ReadingExerciseType;
use App\Enums\Track;
use App\Models\LevelChange;
use App\Models\XpTransaction;

/**
 * The props of the evolution dashboard (spec, section 8.1 and screen 1): filters, numbers, chart series, weak topics,
 * reading statistics, the XP history and the level progress. My title and XP bar come from the shared "player".
 */
final class DashboardPagePresenter
{
    /**
     * @param  list<XpTransaction>  $xpHistory
     * @return array<string, mixed>
     */
    public function present(Dashboard $dashboard, LevelProgress $levelProgress, array $xpHistory): array
    {
        return [
            'filter' => $this->filter($dashboard->filter),
            'filterOptions' => $this->filterOptions($dashboard->filter->track),
            // The filter can show another track; switching makes it the one I train in.
            'activeTrack' => $levelProgress->settings->track->value,
            'evaluationWarning' => $this->evaluationWarning($dashboard),
            'summary' => [
                'reviewCount' => $dashboard->totals->reviewCount,
                'streakDays' => $dashboard->streakDays,
                'averageTime' => $this->duration($dashboard->totals->averageTimeSeconds),
                'verdictAccuracy' => $dashboard->judgementAccuracy->verdictAccuracy,
                'severityAccuracy' => $dashboard->judgementAccuracy->severityAccuracy,
                'evaluationAgreement' => $dashboard->evaluationAgreement->overall->rate,
            ],
            'timeline' => array_map(fn (TimelinePoint $point): array => [
                'label' => $point->evaluatedAt->format('d/m H:i'),
                'score' => $point->score,
                'movingAverage' => $point->movingAverage,
                'speedRatio' => $point->speedRatio,
                'detectionRate' => $point->detectionRate === null ? null : round($point->detectionRate * 100, 1),
                'falsePositives' => $point->falsePositiveCount,
            ], $dashboard->timeline),
            'domainScores' => array_map(fn (DomainPerformance $performance): array => [
                'domain' => $performance->domain,
                'averageScore' => $performance->averageScore,
            ], $dashboard->domainPerformances),
            'weakTopics' => array_map(fn (TopicStanding $standing): array => [
                'domain' => $standing->domain,
                'topic' => $standing->topic,
                'averageScore' => $standing->averageScore,
                'correctCount' => $standing->correctCount,
                'wrongCount' => $standing->wrongCount,
            ], $dashboard->weakTopics),
            'reading' => $this->reading($dashboard),
            'exerciseFormats' => $this->exerciseFormats($dashboard),
            // Spec 3.2.1: apart from the review scores; null without a pull request opened as the author.
            'authorWorkflow' => $dashboard->authorWorkflow === null ? null : [
                'count' => $dashboard->authorWorkflow->count,
                'branch' => $dashboard->authorWorkflow->scores->branch,
                'commits' => $dashboard->authorWorkflow->scores->commits,
                'pullRequest' => $dashboard->authorWorkflow->scores->pullRequest,
            ],
            'xpHistory' => array_map(fn (XpTransaction $transaction): array => [
                'label' => $transaction->created_at->format('d/m H:i'),
                'balance' => $transaction->balance_after,
            ], $xpHistory),
            'levelProgress' => $this->levelProgress($levelProgress),
            'urls' => [
                'dashboard' => route('dashboard'),
                'newPullRequest' => route('pull-requests.store'),
                'next' => route('training.next'),
                'switchTrack' => route('settings.track'),
                'mistakes' => route('mistakes.index'),
                'profile' => route('profile.show'),
            ],
        ];
    }

    /**
     * @return array{track: string, level: string|null, domain: string|null, period: int|null}
     */
    private function filter(DashboardFilter $filter): array
    {
        return [
            'track' => $filter->track->value,
            'level' => $filter->level?->value,
            'domain' => $filter->domain,
            'period' => $filter->periodInDays,
        ];
    }

    /**
     * @return array{tracks: list<array{value: string, label: string}>, levels: list<array{value: string, label: string}>, domains: list<string>, periods: list<int>}
     */
    private function filterOptions(Track $track): array
    {
        return [
            'tracks' => array_map(fn (Track $option): array => ['value' => $option->value, 'label' => $option->label()], Track::cases()),
            'levels' => array_map(fn (Level $level): array => ['value' => $level->value, 'label' => $level->label()], Level::ofTrack($track)),
            'domains' => array_map(strval(...), array_keys(config('domains.'.$track->value, []))),
            'periods' => DashboardFilter::PERIODS_IN_DAYS,
        ];
    }

    /**
     * @return array{agreement: int, minimum: int, auditsUrl: string}|null
     */
    private function evaluationWarning(Dashboard $dashboard): ?array
    {
        if (! $dashboard->needsPromptAdjustment()) {
            return null;
        }

        return [
            'agreement' => (int) round((float) $dashboard->evaluationAgreement->overall->rate * 100),
            'minimum' => (int) round($dashboard->minAgreement * 100),
            'auditsUrl' => route('audits.index'),
        ];
    }

    /**
     * @return array{averageDurationSeconds: int, byType: list<array{name: string, rate: float}>, byConstruct: list<array{name: string, rate: float}>}|null
     */
    private function reading(Dashboard $dashboard): ?array
    {
        $statistics = $dashboard->readingStatistics;

        if (! $dashboard->filter->includesReading() || $statistics->averageDurationSeconds === null) {
            return null;
        }

        return [
            'averageDurationSeconds' => $statistics->averageDurationSeconds,
            'byType' => $this->rates($statistics->accuracyByType, fn (string $type): string => ReadingExerciseType::tryFrom($type)?->label() ?? $type),
            'byConstruct' => $this->rates($statistics->accuracyByConstruct, fn (string $construct): string => (string) config("reading.construct_labels.{$construct}", $construct)),
        ];
    }

    /**
     * @param  array<string, float>  $ratesByName
     * @param  callable(string): string  $label
     * @return list<array{name: string, rate: float}>
     */
    private function rates(array $ratesByName, callable $label): array
    {
        return array_map(
            fn (string $name, float $rate): array => ['name' => $label($name), 'rate' => $rate],
            array_map(strval(...), array_keys($ratesByName)),
            array_values($ratesByName),
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function levelProgress(LevelProgress $progress): array
    {
        $settings = $progress->settings;

        return [
            'level' => $settings->currentLevel()->label(),
            'mode' => $settings->isRecommended() ? 'recomendado' : 'manual',
            'difficulty' => $settings->difficulty,
            'maxDifficulty' => (int) config('training.difficulty.max'),
            'focusDomains' => $settings->focus_domains,
            'settingsUrl' => route('settings.edit'),
            'demotionWarning' => $settings->demotion_watch_reason?->label(),
            'promotion' => [
                'reviewCount' => min($progress->promotion->reviewCount, $progress->promotion->window),
                'window' => $progress->promotion->window,
                'criteria' => array_map($this->criterion(...), $progress->promotion->criteria),
            ],
            'examRequirement' => sprintf(
                'Passar na prova de nível (total ≥ %s e parte adaptativa ≥ %s)',
                $this->decimal((float) config('training.exam.min_total')),
                $this->decimal((float) config('training.exam.min_adaptive')),
            ),
            'exam' => [
                'state' => $this->examState($progress->exam->availability),
                'reviewsMissing' => $progress->exam->reviewsMissing,
                'startUrl' => route('level-exams.store'),
                'examsUrl' => route('level-exams.index'),
            ],
            'changes' => array_map(fn (LevelChange $change): array => [
                'date' => $change->created_at->format('d/m/Y'),
                'from' => $change->from_level->label(),
                'to' => $change->to_level->label(),
                'reason' => $change->reason->label(),
                'url' => route('level-changes.show', $change),
            ], $progress->changes),
        ];
    }

    /**
     * The false positive rate is a ceiling (lower is better); the other criteria are targets to reach.
     *
     * @return array{label: string, value: string, target: string, met: bool, progress: float}
     */
    private function criterion(CriterionProgress $criterion): array
    {
        $isCeiling = $criterion->criterion === PromotionCriterion::FalsePositives;
        $format = $isCeiling ? $this->percent(...) : $this->decimal(...);

        return [
            'label' => $criterion->criterion->label(),
            'value' => $criterion->value === null ? '—' : $format($criterion->value),
            'target' => ($isCeiling ? 'máximo ' : 'meta ').$format($criterion->target),
            'met' => $criterion->met,
            'progress' => $this->criterionProgress($criterion->value, $criterion->target, $isCeiling),
        ];
    }

    private function criterionProgress(?float $value, float $target, bool $isCeiling): float
    {
        if ($value === null) {
            return 0.0;
        }

        if ($isCeiling) {
            return $value <= $target ? 1.0 : $target / max($value, 0.0001);
        }

        return $target <= 0 ? 1.0 : min(1.0, $value / $target);
    }

    private function examState(ExamAvailability $availability): string
    {
        return match (true) {
            $availability === ExamAvailability::Locked => 'locked',
            $availability->isUnlocked() => 'unlocked',
            default => 'early',
        };
    }

    private function duration(?int $seconds): ?string
    {
        return $seconds === null ? null : intdiv($seconds, 60).' min '.($seconds % 60).' s';
    }

    private function decimal(float $value): string
    {
        return number_format($value, 1, ',', '.');
    }

    private function percent(float $value): string
    {
        return number_format($value * 100, 0).'%';
    }

    /**
     * Feature 12: the scaffolding of the code exercises over time, or null without any.
     *
     * @return array{byFormat: list<array{format: string, label: string, count: int, rightRate: float}>, timeline: list<array{index: int, level: int, label: string, right: bool}>}|null
     */
    private function exerciseFormats(Dashboard $dashboard): ?array
    {
        $statistics = $dashboard->exerciseFormats;

        if ($statistics === null || $statistics->timeline === []) {
            return null;
        }

        return [
            'byFormat' => array_map(fn (array $row): array => [
                'format' => $row['format']->value,
                'label' => $row['format']->label(),
                'count' => $row['count'],
                'rightRate' => $row['rightRate'],
            ], $statistics->byFormat),
            // level: 1 (blocks) to 4 (free editor), the higher the less scaffolding.
            'timeline' => array_map(fn (array $point, int $index): array => [
                'index' => $index + 1,
                'level' => (int) array_search($point['format'], ExerciseFormat::cases(), true) + 1,
                'label' => $point['format']->label(),
                'right' => $point['right'],
            ], $statistics->timeline, array_keys($statistics->timeline)),
        ];
    }
}
