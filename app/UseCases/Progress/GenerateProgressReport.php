<?php

declare(strict_types=1);

namespace App\UseCases\Progress;

use App\Data\DashboardFilter;
use App\Enums\ReportPeriod;
use App\Jobs\WriteReportTextJob;
use App\Models\ProgressReport;
use App\Repositories\LessonRepository;
use App\Repositories\ProgressReportRepository;
use App\Repositories\ReadingExerciseRepository;
use App\Repositories\ReviewRepository;
use App\Repositories\TopicProgressRepository;
use App\Repositories\TrainingSettingsRepository;
use App\Services\Progress\ProgressReportCalculator;
use App\Services\Progress\TopicPrioritizer;

/**
 * A weekly or monthly report (spec, section 8.2) of the period that ends now, compared with the period before it.
 * The numbers are saved right away; the queue then asks the LLM for the analysis text.
 */
final class GenerateProgressReport
{
    public function __construct(
        private readonly ReviewRepository $reviews,
        private readonly ReadingExerciseRepository $readingExercises,
        private readonly LessonRepository $lessons,
        private readonly TopicProgressRepository $topicProgress,
        private readonly TopicPrioritizer $prioritizer,
        private readonly ProgressReportCalculator $calculator,
        private readonly ProgressReportRepository $reports,
        private readonly TrainingSettingsRepository $settings,
    ) {}

    public function execute(ReportPeriod $period): ProgressReport
    {
        $end = now()->toImmutable();
        $start = $period->startFor($end);
        $previousStart = $period->startFor($start);
        $allReviews = new DashboardFilter;
        $settings = $this->settings->current();

        $numbers = $this->calculator->calculate(
            $this->reviews->evaluatedRecords($allReviews, $start, $end),
            $this->reviews->evaluatedRecords($allReviews, $previousStart, $start),
            $this->lessons->masteredTopicsBetween($start, $end),
            $this->prioritizer->prioritize(
                $this->topicProgress->standings($settings->track, $settings->currentLevel()),
                $end,
                (int) config('progress.weak_topics.min_reviews'),
                (int) config('progress.weak_topics.limit'),
            ),
            $this->readingExercises->attemptRecords($start, $end),
        );

        $report = $this->reports->create($period, $start, $end, [
            'period' => ['type' => $period->value, 'start' => $start->toDateString(), 'end' => $end->toDateString()],
            ...$numbers,
        ]);

        WriteReportTextJob::dispatch($report->id);

        return $report;
    }
}
