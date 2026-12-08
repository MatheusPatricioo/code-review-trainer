<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Progress;

use App\Data\TimelinePoint;
use App\Services\Progress\ReviewTimelineBuilder;
use Tests\Support\ProgressExamples;
use Tests\TestCase;

class ReviewTimelineBuilderTest extends TestCase
{
    private ReviewTimelineBuilder $builder;

    protected function setUp(): void
    {
        parent::setUp();

        $this->builder = new ReviewTimelineBuilder;
    }

    public function test_there_is_no_point_without_reviews(): void
    {
        $this->assertSame([], $this->builder->build([], movingAverageWindow: 3));
    }

    public function test_each_review_becomes_a_point_with_its_date_and_score(): void
    {
        $points = $this->builder->build([
            ProgressExamples::review(score: 6.0, evaluatedAt: '2026-12-01 10:00:00'),
            ProgressExamples::review(score: 8.0, evaluatedAt: '2026-12-02 15:30:00'),
        ], movingAverageWindow: 3);

        $this->assertSame(
            [['2026-12-01 10:00', 6.0], ['2026-12-02 15:30', 8.0]],
            array_map(fn (TimelinePoint $point): array => [$point->evaluatedAt->format('Y-m-d H:i'), $point->score], $points),
        );
    }

    public function test_the_moving_average_uses_the_reviews_available_before_the_window_fills(): void
    {
        $points = $this->builder->build([
            ProgressExamples::review(score: 6.0),
            ProgressExamples::review(score: 8.0),
        ], movingAverageWindow: 3);

        $this->assertSame([6.0, 7.0], $this->movingAverages($points));
    }

    public function test_the_moving_average_only_uses_the_latest_reviews_of_the_window(): void
    {
        $points = $this->builder->build([
            ProgressExamples::review(score: 3.0),
            ProgressExamples::review(score: 6.0),
            ProgressExamples::review(score: 9.0),
            ProgressExamples::review(score: 9.0),
        ], movingAverageWindow: 3);

        $this->assertSame([3.0, 4.5, 6.0, 8.0], $this->movingAverages($points));
    }

    public function test_each_point_keeps_the_speed_ratio_for_speed_versus_accuracy(): void
    {
        $points = $this->builder->build([ProgressExamples::review(speedRatio: 0.85)], movingAverageWindow: 3);

        $this->assertSame(0.85, $points[0]->speedRatio);
    }

    public function test_each_point_keeps_the_detection_rate_and_the_false_positives(): void
    {
        $points = $this->builder->build([ProgressExamples::review(detectionRate: 0.5, falsePositiveCount: 2)], movingAverageWindow: 3);

        $this->assertSame([0.5, 2], [$points[0]->detectionRate, $points[0]->falsePositiveCount]);
    }

    /**
     * @param  list<TimelinePoint>  $points
     * @return list<float>
     */
    private function movingAverages(array $points): array
    {
        return array_map(fn (TimelinePoint $point): float => $point->movingAverage, $points);
    }
}
