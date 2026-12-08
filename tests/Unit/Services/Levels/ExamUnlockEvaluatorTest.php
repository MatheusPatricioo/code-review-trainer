<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Levels;

use App\Data\ReviewRecord;
use App\Enums\ExamAvailability;
use App\Services\Levels\ExamUnlockEvaluator;
use Tests\Support\ProgressExamples;
use Tests\TestCase;

class ExamUnlockEvaluatorTest extends TestCase
{
    private ExamUnlockEvaluator $evaluator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->evaluator = new ExamUnlockEvaluator(minReviews: 6, earlyReviews: 3, earlyMinAverage: 9.0);
    }

    public function test_before_the_minimum_the_exam_can_only_be_requested_early(): void
    {
        $this->assertSame(ExamAvailability::EarlyRequestOnly, $this->evaluator->availability($this->reviews([8, 8, 8, 8, 8]), reinforcementPending: false));
    }

    public function test_the_minimum_number_of_reviews_unlocks_the_exam(): void
    {
        $this->assertSame(ExamAvailability::Unlocked, $this->evaluator->availability($this->reviews([5, 5, 5, 5, 5, 5]), reinforcementPending: false));
    }

    public function test_high_scores_in_the_first_reviews_unlock_the_exam_earlier(): void
    {
        $this->assertSame(ExamAvailability::UnlockedEarly, $this->evaluator->availability($this->reviews([9, 10, 9]), reinforcementPending: false));
    }

    public function test_only_the_first_reviews_of_the_level_count_for_the_early_unlock(): void
    {
        $this->assertSame(ExamAvailability::EarlyRequestOnly, $this->evaluator->availability($this->reviews([6, 10, 10, 10]), reinforcementPending: false));
    }

    public function test_the_early_unlock_needs_the_first_reviews_done(): void
    {
        $this->assertSame(ExamAvailability::EarlyRequestOnly, $this->evaluator->availability($this->reviews([10, 10]), reinforcementPending: false));
    }

    public function test_a_pending_reinforcement_locks_the_exam(): void
    {
        $this->assertSame(ExamAvailability::Locked, $this->evaluator->availability($this->reviews([9, 9, 9, 9, 9, 9]), reinforcementPending: true));
    }

    public function test_a_full_xp_bar_unlocks_the_exam_before_the_minimum(): void
    {
        $this->assertSame(ExamAvailability::Unlocked, $this->evaluator->availability($this->reviews([8, 8]), reinforcementPending: false, xpBarFull: true));
    }

    public function test_a_full_xp_bar_does_not_skip_a_pending_reinforcement(): void
    {
        $this->assertSame(ExamAvailability::Locked, $this->evaluator->availability($this->reviews([8, 8]), reinforcementPending: true, xpBarFull: true));
    }

    public function test_reviews_missing_for_the_normal_unlock(): void
    {
        $this->assertSame(4, $this->evaluator->reviewsMissing($this->reviews([8, 8])));
    }

    public function test_no_reviews_are_missing_after_the_minimum(): void
    {
        $this->assertSame(0, $this->evaluator->reviewsMissing($this->reviews([8, 8, 8, 8, 8, 8, 8])));
    }

    /**
     * @param  list<int>  $scores
     * @return list<ReviewRecord>
     */
    private function reviews(array $scores): array
    {
        return array_map(fn (int $score): ReviewRecord => ProgressExamples::review(score: (float) $score), $scores);
    }
}
