<?php

declare(strict_types=1);

namespace App\Services\Progress;

use App\Data\DomainPerformance;
use App\Data\PullRequestTopic;
use App\Data\ReadingAttemptRecord;
use App\Data\ReviewRecord;
use App\Data\TopicPriorities;

/**
 * The numbers of a weekly or monthly report (spec, section 8.2), all in PHP: the period against the previous one,
 * what improved and what got worse, the domains, the topics mastered, the topics that need attention and what to train next.
 * The LLM only writes the analysis from these numbers.
 */
final class ProgressReportCalculator
{
    private const int RECOMMENDED_TOPICS = 3;

    /**
     * Each compared metric and whether a higher value is better.
     */
    private const array HIGHER_IS_BETTER = [
        'average_score' => true,
        'pass_rate' => true,
        'verdict_accuracy' => true,
        'severity_accuracy' => true,
        'detection_rate' => true,
        'false_positives_per_review' => false,
        'speed_ratio' => false,
    ];

    public function __construct(
        private readonly JudgementAccuracyCalculator $judgementAccuracyCalculator,
        private readonly DomainPerformanceCalculator $domainPerformanceCalculator,
    ) {}

    /**
     * @param  list<ReviewRecord>  $reviews  the period
     * @param  list<ReviewRecord>  $previousReviews  the period before, with the same length
     * @param  list<PullRequestTopic>  $masteredTopics  mastered during the period
     * @param  list<ReadingAttemptRecord>  $readingAttempts  the period
     * @return array{
     *     reviews: array{count: int, previous_count: int},
     *     metrics: array<string, array{current: float|null, previous: float|null}>,
     *     improved: list<string>,
     *     worsened: list<string>,
     *     domains: list<array{domain: string, reviews: int, average_score: float, previous_average_score: float|null}>,
     *     mastered_topics: list<string>,
     *     attention_topics: list<string>,
     *     recommended_topics: list<string>,
     *     reading: array{attempts: int, accuracy: float|null},
     * }
     */
    public function calculate(array $reviews, array $previousReviews, array $masteredTopics, TopicPriorities $priorities, array $readingAttempts): array
    {
        $current = $this->metrics($reviews);
        $previous = $this->metrics($previousReviews);

        $metrics = [];
        $improved = [];
        $worsened = [];

        foreach (self::HIGHER_IS_BETTER as $name => $higherIsBetter) {
            $metrics[$name] = ['current' => $current[$name], 'previous' => $previous[$name]];

            if ($current[$name] === null || $previous[$name] === null || $current[$name] === $previous[$name]) {
                continue;
            }

            if (($current[$name] > $previous[$name]) === $higherIsBetter) {
                $improved[] = $name;
            } else {
                $worsened[] = $name;
            }
        }

        $attentionTopics = array_map($this->label(...), [...$priorities->due, ...$priorities->weak]);

        return [
            'reviews' => ['count' => count($reviews), 'previous_count' => count($previousReviews)],
            'metrics' => $metrics,
            'improved' => $improved,
            'worsened' => $worsened,
            'domains' => $this->domains($reviews, $previousReviews),
            'mastered_topics' => array_map($this->label(...), $masteredTopics),
            'attention_topics' => $attentionTopics,
            'recommended_topics' => array_slice($attentionTopics, 0, self::RECOMMENDED_TOPICS),
            'reading' => [
                'attempts' => count($readingAttempts),
                'accuracy' => $readingAttempts === []
                    ? null
                    : round(count(array_filter($readingAttempts, fn (ReadingAttemptRecord $attempt): bool => $attempt->isCorrect)) / count($readingAttempts), 3),
            ],
        ];
    }

    /**
     * @param  list<ReviewRecord>  $reviews
     * @return array<string, float|null>
     */
    private function metrics(array $reviews): array
    {
        if ($reviews === []) {
            return array_fill_keys(array_keys(self::HIGHER_IS_BETTER), null);
        }

        $count = count($reviews);
        $accuracy = $this->judgementAccuracyCalculator->calculate($reviews);
        $detectionRates = array_values(array_filter(
            array_map(fn (ReviewRecord $review): ?float => $review->detectionRate, $reviews),
            fn (?float $rate): bool => $rate !== null,
        ));

        return [
            'average_score' => round(array_sum(array_map(fn (ReviewRecord $review): float => $review->finalScore, $reviews)) / $count, 2),
            'pass_rate' => round(count(array_filter($reviews, fn (ReviewRecord $review): bool => $review->passed)) / $count, 3),
            'verdict_accuracy' => $accuracy->verdictAccuracy,
            'severity_accuracy' => $accuracy->severityAccuracy,
            'detection_rate' => $detectionRates === [] ? null : round(array_sum($detectionRates) / count($detectionRates), 3),
            'false_positives_per_review' => round(array_sum(array_map(fn (ReviewRecord $review): int => $review->falsePositiveCount, $reviews)) / $count, 2),
            'speed_ratio' => round(array_sum(array_map(fn (ReviewRecord $review): float => $review->speedRatio, $reviews)) / $count, 2),
        ];
    }

    /**
     * @param  list<ReviewRecord>  $reviews
     * @param  list<ReviewRecord>  $previousReviews
     * @return list<array{domain: string, reviews: int, average_score: float, previous_average_score: float|null}>
     */
    private function domains(array $reviews, array $previousReviews): array
    {
        $previousScores = [];

        foreach ($this->domainPerformanceCalculator->calculate($previousReviews) as $performance) {
            $previousScores[$performance->domain] = $performance->averageScore;
        }

        return array_map(fn (DomainPerformance $performance): array => [
            'domain' => $performance->domain,
            'reviews' => $performance->reviewCount,
            'average_score' => $performance->averageScore,
            'previous_average_score' => $previousScores[$performance->domain] ?? null,
        ], $this->domainPerformanceCalculator->calculate($reviews));
    }

    private function label(PullRequestTopic $topic): string
    {
        return "{$topic->domain} / {$topic->topic}";
    }
}
