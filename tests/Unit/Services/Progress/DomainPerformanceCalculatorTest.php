<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Progress;

use App\Data\DomainPerformance;
use App\Services\Progress\DomainPerformanceCalculator;
use Tests\Support\ProgressExamples;
use Tests\TestCase;

class DomainPerformanceCalculatorTest extends TestCase
{
    private DomainPerformanceCalculator $calculator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->calculator = new DomainPerformanceCalculator;
    }

    public function test_there_is_no_domain_without_reviews(): void
    {
        $this->assertSame([], $this->calculator->calculate([]));
    }

    public function test_each_domain_has_its_review_count_average_score_and_pass_rate(): void
    {
        $performances = $this->calculator->calculate([
            ProgressExamples::review(score: 9.0, domain: 'security', passed: true),
            ProgressExamples::review(score: 5.0, domain: 'security', passed: false),
            ProgressExamples::review(score: 8.0, domain: 'database', passed: true),
        ]);

        $this->assertEquals([
            new DomainPerformance('database', reviewCount: 1, averageScore: 8.0, passRate: 1.0),
            new DomainPerformance('security', reviewCount: 2, averageScore: 7.0, passRate: 0.5),
        ], $performances);
    }

    public function test_the_average_score_is_rounded_to_two_decimals(): void
    {
        $performances = $this->calculator->calculate([
            ProgressExamples::review(score: 7.0),
            ProgressExamples::review(score: 7.0),
            ProgressExamples::review(score: 8.0),
        ]);

        $this->assertSame(7.33, $performances[0]->averageScore);
    }
}
