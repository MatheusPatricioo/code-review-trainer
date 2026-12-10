<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Profile;

use App\Data\CalibrationRow;
use App\Data\ConfidenceOutcome;
use App\Enums\Confidence;
use App\Services\Profile\CalibrationCalculator;
use Tests\TestCase;

class CalibrationCalculatorTest extends TestCase
{
    private CalibrationCalculator $calculator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->calculator = new CalibrationCalculator;
    }

    public function test_without_reviews_every_confidence_has_no_rate(): void
    {
        $this->assertEquals([
            new CalibrationRow(Confidence::Sure, 0, null),
            new CalibrationRow(Confidence::Think, 0, null),
            new CalibrationRow(Confidence::Guessed, 0, null),
        ], $this->calculator->calculate([]));
    }

    public function test_the_rate_is_the_share_of_passed_reviews_of_each_confidence(): void
    {
        $rows = $this->calculator->calculate([
            new ConfidenceOutcome(Confidence::Sure, true),
            new ConfidenceOutcome(Confidence::Sure, true),
            new ConfidenceOutcome(Confidence::Sure, true),
            new ConfidenceOutcome(Confidence::Sure, false),
            new ConfidenceOutcome(Confidence::Guessed, false),
        ]);

        $this->assertEquals([
            new CalibrationRow(Confidence::Sure, 4, 0.75),
            new CalibrationRow(Confidence::Think, 0, null),
            new CalibrationRow(Confidence::Guessed, 1, 0.0),
        ], $rows);
    }

    public function test_the_rows_keep_the_order_of_the_confidence_whatever_the_order_of_the_reviews(): void
    {
        $rows = $this->calculator->calculate([
            new ConfidenceOutcome(Confidence::Guessed, true),
            new ConfidenceOutcome(Confidence::Think, true),
        ]);

        $this->assertSame([Confidence::Sure, Confidence::Think, Confidence::Guessed], array_map(fn (CalibrationRow $row): Confidence => $row->confidence, $rows));
    }
}
