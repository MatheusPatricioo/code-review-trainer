<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Progress;

use App\Services\Progress\JudgementAccuracyCalculator;
use Tests\Support\ProgressExamples;
use Tests\TestCase;

class JudgementAccuracyCalculatorTest extends TestCase
{
    private JudgementAccuracyCalculator $calculator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->calculator = new JudgementAccuracyCalculator;
    }

    public function test_there_is_no_accuracy_without_reviews(): void
    {
        $accuracy = $this->calculator->calculate([]);

        $this->assertSame([null, null], [$accuracy->verdictAccuracy, $accuracy->severityAccuracy]);
    }

    public function test_the_verdict_accuracy_is_the_share_of_right_verdicts(): void
    {
        $accuracy = $this->calculator->calculate([
            ProgressExamples::review(verdictCorrect: true),
            ProgressExamples::review(verdictCorrect: true),
            ProgressExamples::review(verdictCorrect: true),
            ProgressExamples::review(verdictCorrect: false),
        ]);

        $this->assertSame(0.75, $accuracy->verdictAccuracy);
    }

    public function test_the_severity_accuracy_is_the_average_of_the_reviews_that_measured_it(): void
    {
        $accuracy = $this->calculator->calculate([
            ProgressExamples::review(severityAccuracy: 1.0),
            ProgressExamples::review(severityAccuracy: 0.5),
            ProgressExamples::review(severityAccuracy: null),
        ]);

        $this->assertSame(0.75, $accuracy->severityAccuracy);
    }

    public function test_there_is_no_severity_accuracy_when_no_review_measured_it(): void
    {
        $accuracy = $this->calculator->calculate([ProgressExamples::review(severityAccuracy: null)]);

        $this->assertNull($accuracy->severityAccuracy);
    }
}
