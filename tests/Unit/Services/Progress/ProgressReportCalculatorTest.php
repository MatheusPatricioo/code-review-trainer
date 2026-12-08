<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Progress;

use App\Data\PullRequestTopic;
use App\Data\ReadingAttemptRecord;
use App\Data\TopicPriorities;
use App\Enums\ReadingExerciseType;
use App\Services\Progress\DomainPerformanceCalculator;
use App\Services\Progress\JudgementAccuracyCalculator;
use App\Services\Progress\ProgressReportCalculator;
use Tests\Support\ProgressExamples;
use Tests\TestCase;

class ProgressReportCalculatorTest extends TestCase
{
    private ProgressReportCalculator $calculator;

    private TopicPriorities $noPriorities;

    protected function setUp(): void
    {
        parent::setUp();

        $this->calculator = new ProgressReportCalculator(new JudgementAccuracyCalculator, new DomainPerformanceCalculator);
        $this->noPriorities = new TopicPriorities([], []);
    }

    public function test_a_period_without_training_has_empty_numbers(): void
    {
        $numbers = $this->calculator->calculate([], [], [], $this->noPriorities, []);

        $this->assertSame(
            [['count' => 0, 'previous_count' => 0], null, [], [], [], ['attempts' => 0, 'accuracy' => null]],
            [$numbers['reviews'], $numbers['metrics']['average_score']['current'], $numbers['improved'], $numbers['worsened'], $numbers['domains'], $numbers['reading']],
        );
    }

    public function test_the_metrics_compare_the_period_with_the_previous_one(): void
    {
        $numbers = $this->calculator->calculate(
            [ProgressExamples::review(score: 8.0), ProgressExamples::review(score: 9.0)],
            [ProgressExamples::review(score: 6.0)],
            [],
            $this->noPriorities,
            [],
        );

        $this->assertSame(
            [['count' => 2, 'previous_count' => 1], ['current' => 8.5, 'previous' => 6.0]],
            [$numbers['reviews'], $numbers['metrics']['average_score']],
        );
    }

    public function test_a_higher_score_and_pass_rate_count_as_improved(): void
    {
        $numbers = $this->calculator->calculate(
            [ProgressExamples::review(score: 9.0, passed: true)],
            [ProgressExamples::review(score: 5.0, passed: false)],
            [],
            $this->noPriorities,
            [],
        );

        $this->assertSame(['average_score', 'pass_rate'], $numbers['improved']);
    }

    public function test_more_false_positives_and_a_slower_review_count_as_worsened(): void
    {
        $numbers = $this->calculator->calculate(
            [ProgressExamples::review(falsePositiveCount: 2, speedRatio: 1.5)],
            [ProgressExamples::review(falsePositiveCount: 0, speedRatio: 1.0)],
            [],
            $this->noPriorities,
            [],
        );

        $this->assertSame(['false_positives_per_review', 'speed_ratio'], $numbers['worsened']);
    }

    public function test_a_metric_without_a_previous_value_is_neither_improved_nor_worsened(): void
    {
        $numbers = $this->calculator->calculate([ProgressExamples::review(score: 9.0)], [], [], $this->noPriorities, []);

        $this->assertSame([[], []], [$numbers['improved'], $numbers['worsened']]);
    }

    public function test_the_detection_rate_averages_only_the_pull_requests_with_issues(): void
    {
        $numbers = $this->calculator->calculate(
            [ProgressExamples::review(detectionRate: 0.5), ProgressExamples::review(detectionRate: null)],
            [],
            [],
            $this->noPriorities,
            [],
        );

        $this->assertSame(0.5, $numbers['metrics']['detection_rate']['current']);
    }

    public function test_each_domain_shows_its_score_against_the_previous_period(): void
    {
        $numbers = $this->calculator->calculate(
            [ProgressExamples::review(score: 8.0, domain: 'database'), ProgressExamples::review(score: 7.0, domain: 'security')],
            [ProgressExamples::review(score: 5.0, domain: 'database')],
            [],
            $this->noPriorities,
            [],
        );

        $this->assertSame([
            ['domain' => 'database', 'reviews' => 1, 'average_score' => 8.0, 'previous_average_score' => 5.0],
            ['domain' => 'security', 'reviews' => 1, 'average_score' => 7.0, 'previous_average_score' => null],
        ], $numbers['domains']);
    }

    public function test_the_mastered_topics_are_listed(): void
    {
        $numbers = $this->calculator->calculate([], [], [new PullRequestTopic('database', 'indexes')], $this->noPriorities, []);

        $this->assertSame(['database / indexes'], $numbers['mastered_topics']);
    }

    public function test_due_reviews_and_weak_topics_need_attention_and_the_first_three_are_recommended(): void
    {
        $priorities = new TopicPriorities(
            due: [new PullRequestTopic('database', 'indexes')],
            weak: [new PullRequestTopic('security', 'XSS'), new PullRequestTopic('design', 'coupling'), new PullRequestTopic('database', 'locks')],
        );

        $numbers = $this->calculator->calculate([], [], [], $priorities, []);

        $this->assertSame(
            [
                ['database / indexes', 'security / XSS', 'design / coupling', 'database / locks'],
                ['database / indexes', 'security / XSS', 'design / coupling'],
            ],
            [$numbers['attention_topics'], $numbers['recommended_topics']],
        );
    }

    public function test_the_reading_attempts_show_their_count_and_accuracy(): void
    {
        $numbers = $this->calculator->calculate([], [], [], $this->noPriorities, [
            new ReadingAttemptRecord(ReadingExerciseType::PredictOutput, 'recursion', true, 30),
            new ReadingAttemptRecord(ReadingExerciseType::PredictOutput, 'recursion', false, 30),
        ]);

        $this->assertSame(['attempts' => 2, 'accuracy' => 0.5], $numbers['reading']);
    }
}
