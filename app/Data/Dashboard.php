<?php

declare(strict_types=1);

namespace App\Data;

/**
 * Every number of the evolution dashboard (spec, section 8.1), already calculated in PHP.
 */
final readonly class Dashboard
{
    /**
     * @param  list<TimelinePoint>  $timeline
     * @param  list<DomainPerformance>  $domainPerformances
     * @param  list<TopicStanding>  $weakTopics
     */
    public function __construct(
        public DashboardFilter $filter,
        public array $timeline,
        public array $domainPerformances,
        public JudgementAccuracy $judgementAccuracy,
        public array $weakTopics,
        public ReviewTotals $totals,
        public int $streakDays,
        public ReadingStatistics $readingStatistics,
        public AgreementReport $evaluationAgreement,
        public float $minAgreement,
        public ?ExerciseFormatStatistics $exerciseFormats = null,
        public ?AuthorWorkflowAverages $authorWorkflow = null,
    ) {}

    /**
     * The audit says the evaluation is not reliable enough (spec, section 8.9).
     */
    public function needsPromptAdjustment(): bool
    {
        return $this->evaluationAgreement->isBelow($this->minAgreement);
    }
}
