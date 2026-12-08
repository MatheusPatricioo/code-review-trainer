<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Reviews;

use App\Services\Reviews\LegacyReviewScoreCalculator;
use PHPUnit\Framework\TestCase;

class LegacyReviewScoreCalculatorTest extends TestCase
{
    private LegacyReviewScoreCalculator $calculator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->calculator = new LegacyReviewScoreCalculator(detectionWeight: 7.0, verdictWeight: 3.0, falsePositivePenalty: 1.5);
    }

    public function test_finding_every_issue_with_the_right_verdict_scores_ten(): void
    {
        $this->assertSame(10.0, $this->calculator->calculate(issuesTotal: 2, issuesFound: 2, falsePositives: 0, verdictCorrect: true));
    }

    public function test_finding_half_of_the_issues_scores_half_of_the_detection_weight(): void
    {
        $this->assertSame(6.5, $this->calculator->calculate(issuesTotal: 2, issuesFound: 1, falsePositives: 0, verdictCorrect: true));
    }

    public function test_a_wrong_verdict_loses_the_verdict_weight(): void
    {
        $this->assertSame(7.0, $this->calculator->calculate(issuesTotal: 2, issuesFound: 2, falsePositives: 0, verdictCorrect: false));
    }

    public function test_each_false_positive_subtracts_the_penalty(): void
    {
        $this->assertSame(7.0, $this->calculator->calculate(issuesTotal: 1, issuesFound: 1, falsePositives: 2, verdictCorrect: true));
    }

    public function test_the_score_never_goes_below_zero(): void
    {
        $this->assertSame(0.0, $this->calculator->calculate(issuesTotal: 1, issuesFound: 0, falsePositives: 3, verdictCorrect: false));
    }

    public function test_approving_a_clean_pull_request_without_comments_scores_ten(): void
    {
        $this->assertSame(10.0, $this->calculator->calculate(issuesTotal: 0, issuesFound: 0, falsePositives: 0, verdictCorrect: true));
    }

    public function test_a_false_positive_on_a_clean_pull_request_subtracts_the_penalty(): void
    {
        $this->assertSame(8.5, $this->calculator->calculate(issuesTotal: 0, issuesFound: 0, falsePositives: 1, verdictCorrect: true));
    }

    public function test_blocking_a_clean_pull_request_loses_the_verdict_weight(): void
    {
        $this->assertSame(7.0, $this->calculator->calculate(issuesTotal: 0, issuesFound: 0, falsePositives: 0, verdictCorrect: false));
    }

    public function test_the_score_is_rounded_to_one_decimal(): void
    {
        $this->assertSame(5.3, $this->calculator->calculate(issuesTotal: 3, issuesFound: 1, falsePositives: 0, verdictCorrect: true));
    }
}
