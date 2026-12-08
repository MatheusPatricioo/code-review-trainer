<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Progress;

use App\Services\Progress\ReviewTotalsCalculator;
use Tests\Support\ProgressExamples;
use Tests\TestCase;

class ReviewTotalsCalculatorTest extends TestCase
{
    private ReviewTotalsCalculator $calculator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->calculator = new ReviewTotalsCalculator;
    }

    public function test_there_are_no_totals_without_reviews(): void
    {
        $totals = $this->calculator->calculate([]);

        $this->assertSame([0, null], [$totals->reviewCount, $totals->averageTimeSeconds]);
    }

    public function test_the_totals_count_the_reviews_and_average_their_time(): void
    {
        $totals = $this->calculator->calculate([
            ProgressExamples::review(timeSpentSeconds: 300),
            ProgressExamples::review(timeSpentSeconds: 400),
            ProgressExamples::review(timeSpentSeconds: 800),
        ]);

        $this->assertSame([3, 500], [$totals->reviewCount, $totals->averageTimeSeconds]);
    }

    public function test_the_average_time_is_rounded_to_whole_seconds(): void
    {
        $totals = $this->calculator->calculate([
            ProgressExamples::review(timeSpentSeconds: 300),
            ProgressExamples::review(timeSpentSeconds: 301),
        ]);

        $this->assertSame(301, $totals->averageTimeSeconds);
    }
}
