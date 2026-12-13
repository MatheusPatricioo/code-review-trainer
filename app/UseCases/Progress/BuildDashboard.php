<?php

declare(strict_types=1);

namespace App\UseCases\Progress;

use App\Data\Dashboard;
use App\Data\DashboardFilter;
use App\Data\ExerciseOutcome;
use App\Data\ReadingStatistics;
use App\Enums\AuditKind;
use App\Models\Exercise;
use App\Repositories\AuthorSubmissionRepository;
use App\Repositories\EvaluationAuditRepository;
use App\Repositories\ExerciseRepository;
use App\Repositories\ReadingExerciseRepository;
use App\Repositories\ReviewRepository;
use App\Repositories\TopicProgressRepository;
use App\Services\Audit\AuditAgreementCalculator;
use App\Services\Progress\DomainPerformanceCalculator;
use App\Services\Progress\ExerciseFormatStatisticsCalculator;
use App\Services\Progress\JudgementAccuracyCalculator;
use App\Services\Progress\ReadingStatisticsCalculator;
use App\Services\Progress\ReviewTimelineBuilder;
use App\Services\Progress\ReviewTotalsCalculator;
use App\Services\Progress\TrainingStreakCalculator;
use App\Services\Progress\WeakTopicsRanker;

/**
 * The evolution dashboard (spec, section 8.1): reads the data that matches the filters and lets the PHP calculations do the numbers.
 * The training streak and the evaluation reliability (audit agreement) ignore the filters.
 */
final class BuildDashboard
{
    public function __construct(
        private readonly ReviewRepository $reviews,
        private readonly ReadingExerciseRepository $readingExercises,
        private readonly TopicProgressRepository $topicProgress,
        private readonly ReviewTimelineBuilder $timelineBuilder,
        private readonly DomainPerformanceCalculator $domainPerformanceCalculator,
        private readonly JudgementAccuracyCalculator $judgementAccuracyCalculator,
        private readonly WeakTopicsRanker $weakTopicsRanker,
        private readonly ReviewTotalsCalculator $totalsCalculator,
        private readonly TrainingStreakCalculator $streakCalculator,
        private readonly ReadingStatisticsCalculator $readingStatisticsCalculator,
        private readonly EvaluationAuditRepository $audits,
        private readonly AuditAgreementCalculator $agreementCalculator,
        private readonly ExerciseRepository $exercises,
        private readonly ExerciseFormatStatisticsCalculator $formatStatisticsCalculator,
        private readonly AuthorSubmissionRepository $authorSubmissions,
    ) {}

    public function execute(DashboardFilter $filter): Dashboard
    {
        $now = now()->toImmutable();
        $since = $filter->since($now);
        $reviews = $this->reviews->evaluatedRecords($filter, $since);

        return new Dashboard(
            filter: $filter,
            timeline: $this->timelineBuilder->build($reviews, (int) config('progress.moving_average_window')),
            domainPerformances: $this->domainPerformanceCalculator->calculate($reviews),
            judgementAccuracy: $this->judgementAccuracyCalculator->calculate($reviews),
            weakTopics: $this->weakTopicsRanker->rank(
                $this->topicProgress->standings($filter->track, $filter->level, $filter->domain),
                (int) config('progress.weak_topics.min_reviews'),
                (int) config('progress.weak_topics.limit'),
            ),
            totals: $this->totalsCalculator->calculate($reviews),
            streakDays: $this->streakCalculator->calculate(
                [...$this->reviews->evaluationMoments(), ...$this->readingExercises->attemptMoments()],
                $now,
            ),
            readingStatistics: $filter->includesReading()
                ? $this->readingStatisticsCalculator->calculate($this->readingExercises->attemptRecords($since))
                : new ReadingStatistics([], [], null),
            evaluationAgreement: $this->agreementCalculator->calculate($this->audits->outcomes(AuditKind::Review)),
            minAgreement: (float) config('audit.min_agreement'),
            exerciseFormats: $this->formatStatisticsCalculator->calculate(
                array_map(
                    fn (Exercise $exercise): ExerciseOutcome => ExerciseOutcome::of($exercise, (int) config('teaching.mastery.max_attempts_to_count')),
                    $this->exercises->finishedWithFormatFor($filter, $since),
                ),
                timelineSize: 30,
            ),
            authorWorkflow: $this->authorSubmissions->averages($filter, $since),
        );
    }
}
