<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Levels;

use App\Data\LevelCriteria;
use App\Data\ReviewRecord;
use App\Enums\DemotionReason;
use App\Enums\PromotionCriterion;
use App\Services\Levels\LevelEvaluator;
use Tests\Support\ProgressExamples;
use Tests\TestCase;

class LevelEvaluatorTest extends TestCase
{
    private LevelEvaluator $evaluator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->evaluator = new LevelEvaluator(new LevelCriteria(
            promotionWindow: 4,
            promotionMinAverage: 8.0,
            promotionMinDomainAverage: 7.0,
            promotionMaxFalsePositiveRate: 0.10,
            demotionWindow: 3,
            demotionMaxAverage: 5.0,
            demotionFailedLessonRounds: 3,
            stagnationReviews: 6,
        ));
    }

    public function test_every_promotion_criterion_is_met_with_good_reviews_in_the_window(): void
    {
        $this->assertTrue($this->evaluator->promotionProgress($this->reviews([9, 9, 8, 8]))->allMet());
    }

    public function test_no_promotion_criterion_is_met_before_the_window_is_full(): void
    {
        $progress = $this->evaluator->promotionProgress($this->reviews([10, 10, 10]));

        $this->assertSame([false, false, false], array_map(fn ($criterion): bool => $criterion->met, $progress->criteria));
    }

    public function test_the_average_uses_only_the_latest_reviews_of_the_window(): void
    {
        $progress = $this->evaluator->promotionProgress($this->reviews([2, 8, 8, 8, 8]));

        $this->assertEquals(8.0, $progress->criterion(PromotionCriterion::Average)->value);
    }

    public function test_an_average_below_the_minimum_is_not_met(): void
    {
        $this->assertFalse($this->evaluator->promotionProgress($this->reviews([8, 8, 8, 7.5]))->criterion(PromotionCriterion::Average)->met);
    }

    public function test_the_domain_criterion_shows_the_weakest_domain(): void
    {
        $reviews = [
            ProgressExamples::review(score: 10, domain: 'database'),
            ProgressExamples::review(score: 10, domain: 'database'),
            ProgressExamples::review(score: 9, domain: 'security'),
            ProgressExamples::review(score: 6, domain: 'security'),
        ];

        $criterion = $this->evaluator->promotionProgress($reviews)->criterion(PromotionCriterion::Domains);

        $this->assertEquals([7.5, true], [$criterion->value, $criterion->met]);
    }

    public function test_a_domain_below_the_minimum_blocks_the_promotion_even_with_a_high_average(): void
    {
        $reviews = [
            ProgressExamples::review(score: 10, domain: 'database'),
            ProgressExamples::review(score: 10, domain: 'database'),
            ProgressExamples::review(score: 10, domain: 'database'),
            ProgressExamples::review(score: 6, domain: 'security'),
        ];

        $progress = $this->evaluator->promotionProgress($reviews);

        $this->assertEquals([true, false], [$progress->criterion(PromotionCriterion::Average)->met, $progress->criterion(PromotionCriterion::Domains)->met]);
    }

    public function test_the_false_positive_rate_is_the_share_of_false_positive_comments(): void
    {
        $reviews = [
            ProgressExamples::review(falsePositiveCount: 1, commentCount: 5),
            ProgressExamples::review(falsePositiveCount: 0, commentCount: 5),
            ProgressExamples::review(falsePositiveCount: 0, commentCount: 5),
            ProgressExamples::review(falsePositiveCount: 1, commentCount: 5),
        ];

        $criterion = $this->evaluator->promotionProgress($reviews)->criterion(PromotionCriterion::FalsePositives);

        $this->assertEquals([0.1, true], [$criterion->value, $criterion->met]);
    }

    public function test_a_false_positive_rate_above_the_maximum_is_not_met(): void
    {
        $reviews = [
            ProgressExamples::review(falsePositiveCount: 2, commentCount: 4),
            ...$this->reviews([9, 9, 9]),
        ];

        $this->assertFalse($this->evaluator->promotionProgress($reviews)->criterion(PromotionCriterion::FalsePositives)->met);
    }

    public function test_reviews_without_comments_have_no_false_positives(): void
    {
        $reviews = array_map(fn (): ReviewRecord => ProgressExamples::review(commentCount: 0), range(1, 4));

        $this->assertEquals(0.0, $this->evaluator->promotionProgress($reviews)->criterion(PromotionCriterion::FalsePositives)->value);
    }

    public function test_without_reviews_the_criteria_have_no_value(): void
    {
        $progress = $this->evaluator->promotionProgress([]);

        $this->assertSame([null, null, null], array_map(fn ($criterion): ?float => $criterion->value, $progress->criteria));
    }

    public function test_a_low_average_in_the_demotion_window_asks_for_a_demotion(): void
    {
        $this->assertSame(DemotionReason::LowAverage, $this->evaluator->demotionReason($this->reviews([9, 4, 5, 5]), highestLessonRound: 1));
    }

    public function test_an_average_at_the_demotion_limit_does_not_ask_for_a_demotion(): void
    {
        $this->assertNull($this->evaluator->demotionReason($this->reviews([5, 5, 5]), highestLessonRound: 1));
    }

    public function test_a_low_average_before_the_demotion_window_is_full_does_not_ask_for_a_demotion(): void
    {
        $this->assertNull($this->evaluator->demotionReason($this->reviews([1, 1]), highestLessonRound: 1));
    }

    public function test_a_lesson_failed_three_rounds_in_a_row_asks_for_a_demotion(): void
    {
        $this->assertSame(DemotionReason::RepeatedLessonFailure, $this->evaluator->demotionReason([], highestLessonRound: 4));
    }

    public function test_a_lesson_failed_two_rounds_does_not_ask_for_a_demotion(): void
    {
        $this->assertNull($this->evaluator->demotionReason([], highestLessonRound: 3));
    }

    public function test_many_reviews_without_improvement_ask_for_a_demotion(): void
    {
        $this->assertSame(DemotionReason::NoProgress, $this->evaluator->demotionReason($this->reviews([7, 7, 7, 7, 6, 7]), highestLessonRound: 0));
    }

    public function test_many_reviews_with_improvement_do_not_ask_for_a_demotion(): void
    {
        $this->assertNull($this->evaluator->demotionReason($this->reviews([6, 6, 6, 7, 7, 7]), highestLessonRound: 0));
    }

    public function test_no_progress_needs_the_minimum_number_of_reviews(): void
    {
        $this->assertNull($this->evaluator->demotionReason($this->reviews([7, 7, 7, 7, 7]), highestLessonRound: 0));
    }

    /**
     * @param  list<float|int>  $scores
     * @return list<ReviewRecord>
     */
    private function reviews(array $scores): array
    {
        return array_map(fn (float|int $score): ReviewRecord => ProgressExamples::review(score: (float) $score), $scores);
    }
}
