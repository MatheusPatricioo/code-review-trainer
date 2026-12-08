<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Reviews;

use App\Data\ReviewMetrics;
use App\Data\ScoringWeights;
use App\Services\Reviews\ReviewScoreCalculator;
use PHPUnit\Framework\TestCase;

class ReviewScoreCalculatorTest extends TestCase
{
    private ReviewScoreCalculator $calculator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->calculator = $this->calculatorWithTimeWeight(0.0);
    }

    public function test_a_perfect_review_scores_ten(): void
    {
        $this->assertSame(10.0, $this->calculator->calculate($this->metrics()));
    }

    public function test_each_issue_not_found_costs_its_share_of_the_detection_weight(): void
    {
        $this->assertSame(8.5, $this->calculator->calculate($this->metrics(detectionRate: 0.5)));
    }

    public function test_a_wrong_verdict_costs_the_verdict_weight(): void
    {
        $this->assertSame(8.0, $this->calculator->calculate($this->metrics(verdictCorrect: false)));
    }

    public function test_each_false_positive_costs_the_penalty(): void
    {
        $this->assertSame(8.0, $this->calculator->calculate($this->metrics(falsePositiveCount: 2)));
    }

    public function test_the_concept_answer_counts_with_its_weight(): void
    {
        $this->assertSame(8.5, $this->calculator->calculate($this->metrics(conceptAnswerScore: 0.0)));
    }

    public function test_the_judgement_metrics_count_with_their_weights(): void
    {
        // severity 1.0 x 0.5 + quality 0.75 x 0.5 + prioritization 0.75 x 0.5 + actionability 0.5 x 0.5 = 1.5 lost
        $metrics = $this->metrics(severityAccuracy: 0.5, commentQuality: 0.5, prioritizationScore: 0.5, actionabilityScore: 0.5);

        $this->assertSame(8.5, $this->calculator->calculate($metrics));
    }

    public function test_noise_costs_its_weight_in_proportion(): void
    {
        $this->assertSame(9.8, $this->calculator->calculate($this->metrics(noiseRatio: 0.5, hasSeriousIssue: false)));
    }

    public function test_noise_costs_double_when_the_pull_request_has_a_serious_issue(): void
    {
        $this->assertSame(9.5, $this->calculator->calculate($this->metrics(noiseRatio: 0.5, hasSeriousIssue: true)));
    }

    public function test_a_missing_judgement_metric_is_earned_on_a_pull_request_without_issues(): void
    {
        $this->assertSame(10.0, $this->calculator->calculate($this->metrics(severityAccuracy: null, commentQuality: null, hasIssues: false, hasSeriousIssue: false)));
    }

    public function test_a_missing_judgement_metric_is_lost_on_a_pull_request_with_issues(): void
    {
        $this->assertSame(8.3, $this->calculator->calculate($this->metrics(severityAccuracy: null, commentQuality: null)));
    }

    public function test_the_score_never_goes_below_zero(): void
    {
        $this->assertSame(0.0, $this->calculator->calculate($this->metrics(detectionRate: 0.0, verdictCorrect: false, falsePositiveCount: 20)));
    }

    public function test_a_perfect_review_with_a_perfect_deep_dive_scores_ten(): void
    {
        $this->assertSame(10.0, $this->calculator->calculate($this->metrics(), depthScore: 1.0));
    }

    public function test_a_deep_dive_with_no_depth_costs_its_weight(): void
    {
        $this->assertSame(8.0, $this->calculator->calculate($this->metrics(), depthScore: 0.0));
    }

    public function test_the_depth_counts_in_proportion(): void
    {
        $this->assertSame(9.0, $this->calculator->calculate($this->metrics(), depthScore: 0.5));
    }

    public function test_with_a_deep_dive_the_other_metrics_shrink_in_proportion(): void
    {
        // 8.5 of 10 without depth, scaled to 8 points (6.8), plus the full depth (2.0)
        $this->assertSame(8.8, $this->calculator->calculate($this->metrics(detectionRate: 0.5), depthScore: 1.0));
    }

    public function test_with_a_deep_dive_a_false_positive_still_costs_the_whole_penalty(): void
    {
        $this->assertSame(9.0, $this->calculator->calculate($this->metrics(falsePositiveCount: 1), depthScore: 1.0));
    }

    public function test_with_time_weight_zero_a_fast_review_gets_no_bonus(): void
    {
        $this->assertSame(8.5, $this->calculator->calculate($this->metrics(detectionRate: 0.5, speedRatio: 0.2)));
    }

    public function test_with_time_weight_a_fast_approved_review_gets_a_bonus(): void
    {
        $calculator = $this->calculatorWithTimeWeight(1.0);

        // 8.5 + 1.0 x (1 - 0.5)
        $this->assertSame(9.0, $calculator->calculate($this->metrics(detectionRate: 0.5, speedRatio: 0.5)));
    }

    public function test_with_time_weight_a_fast_failed_review_gets_no_bonus(): void
    {
        $calculator = $this->calculatorWithTimeWeight(1.0);

        $this->assertSame(5.0, $calculator->calculate($this->metrics(detectionRate: 0.0, verdictCorrect: true, falsePositiveCount: 2, speedRatio: 0.2)));
    }

    public function test_with_time_weight_a_slow_review_loses_nothing(): void
    {
        $calculator = $this->calculatorWithTimeWeight(1.0);

        $this->assertSame(8.5, $calculator->calculate($this->metrics(detectionRate: 0.5, speedRatio: 1.8)));
    }

    public function test_the_time_bonus_never_takes_the_score_above_ten(): void
    {
        $this->assertSame(10.0, $this->calculatorWithTimeWeight(1.0)->calculate($this->metrics(speedRatio: 0.2)));
    }

    public function test_a_review_passes_at_the_passing_score(): void
    {
        $this->assertTrue($this->calculator->passed(7.0));
    }

    public function test_a_review_fails_below_the_passing_score(): void
    {
        $this->assertFalse($this->calculator->passed(6.9));
    }

    private function calculatorWithTimeWeight(float $timeWeight): ReviewScoreCalculator
    {
        return new ReviewScoreCalculator(
            new ScoringWeights(
                detection: 3.0,
                verdict: 2.0,
                conceptAnswer: 1.5,
                severity: 1.0,
                commentQuality: 0.75,
                prioritization: 0.75,
                actionability: 0.5,
                noise: 0.5,
                time: $timeWeight,
            ),
            falsePositivePenalty: 1.0,
            noiseMultiplierWithSeriousIssues: 2.0,
            deepDiveWeight: 2.0,
            passingScore: 7.0,
        );
    }

    private function metrics(
        float $detectionRate = 1.0,
        int $falsePositiveCount = 0,
        ?float $severityAccuracy = 1.0,
        bool $verdictCorrect = true,
        ?float $commentQuality = 1.0,
        float $prioritizationScore = 1.0,
        float $noiseRatio = 0.0,
        float $actionabilityScore = 1.0,
        float $conceptAnswerScore = 1.0,
        float $speedRatio = 1.0,
        bool $hasIssues = true,
        bool $hasSeriousIssue = true,
    ): ReviewMetrics {
        return new ReviewMetrics(
            detectionRate: $detectionRate,
            falsePositiveCount: $falsePositiveCount,
            explanationScore: null,
            severityAccuracy: $severityAccuracy,
            verdictCorrect: $verdictCorrect,
            commentQuality: $commentQuality,
            prioritizationScore: $prioritizationScore,
            noiseRatio: $noiseRatio,
            actionabilityScore: $actionabilityScore,
            conceptAnswerScore: $conceptAnswerScore,
            speedRatio: $speedRatio,
            hasIssues: $hasIssues,
            hasSeriousIssue: $hasSeriousIssue,
        );
    }
}
