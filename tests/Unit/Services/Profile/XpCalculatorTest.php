<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Profile;

use App\Data\XpAward;
use App\Enums\ExerciseFormat;
use App\Enums\XpReason;
use App\Services\Profile\XpCalculator;
use PHPUnit\Framework\TestCase;

class XpCalculatorTest extends TestCase
{
    private XpCalculator $calculator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->calculator = new XpCalculator(
            review: ['pass_from' => 7.0, 'neutral_from' => 5.0, 'gain_min' => 20, 'gain_max' => 50, 'loss' => 20],
            difficulty: ['gain_increase_per_step' => 0.10, 'loss_reduction_per_step' => 0.10],
            bonuses: ['clean_approval' => 10, 'exercise_solved' => 5, 'lesson_mastered' => 30, 'level_exam_passed' => 100],
            exerciseFormatMultipliers: ['blocks' => 0.5, 'gaps' => 0.75, 'skeleton' => 1.0, 'free' => 1.25],
        );
    }

    public function test_a_passed_review_gains_xp(): void
    {
        $this->assertEquals(new XpAward(20, XpReason::ReviewPassed), $this->calculator->forReview(7.0, 1, cleanApproval: false));
    }

    public function test_a_higher_score_gains_more_xp(): void
    {
        $this->assertSame(35, $this->calculator->forReview(8.5, 1, cleanApproval: false)->amount);
    }

    public function test_a_perfect_score_gains_the_maximum(): void
    {
        $this->assertSame(50, $this->calculator->forReview(10.0, 1, cleanApproval: false)->amount);
    }

    public function test_a_review_in_the_middle_is_neutral(): void
    {
        $this->assertEquals(new XpAward(0, XpReason::ReviewNeutral), $this->calculator->forReview(6.9, 1, cleanApproval: false));
    }

    public function test_the_neutral_band_starts_at_its_minimum_score(): void
    {
        $this->assertSame(XpReason::ReviewNeutral, $this->calculator->forReview(5.0, 1, cleanApproval: false)->reason);
    }

    public function test_a_failed_review_loses_xp(): void
    {
        $this->assertEquals(new XpAward(-20, XpReason::ReviewFailed), $this->calculator->forReview(4.9, 1, cleanApproval: false));
    }

    public function test_a_higher_difficulty_gains_more_on_a_passed_review(): void
    {
        // 20 × (1 + 0.1 × 2) = 24.
        $this->assertSame(24, $this->calculator->forReview(7.0, 3, cleanApproval: false)->amount);
    }

    public function test_a_higher_difficulty_loses_less_on_a_failed_review(): void
    {
        // 20 × (1 − 0.1 × 4) = 12.
        $this->assertSame(-12, $this->calculator->forReview(2.0, 5, cleanApproval: false)->amount);
    }

    public function test_the_difficulty_does_not_change_a_neutral_review(): void
    {
        $this->assertSame(0, $this->calculator->forReview(6.0, 5, cleanApproval: false)->amount);
    }

    public function test_a_clean_approval_adds_a_bonus_to_a_passed_review(): void
    {
        $this->assertEquals(new XpAward(30, XpReason::ReviewPassed, bonus: 10), $this->calculator->forReview(7.0, 1, cleanApproval: true));
    }

    public function test_a_clean_approval_does_not_turn_a_neutral_review_into_a_gain(): void
    {
        $this->assertSame(0, $this->calculator->forReview(6.0, 1, cleanApproval: true)->amount);
    }

    public function test_a_solved_exercise_gives_a_little_xp(): void
    {
        $this->assertEquals(new XpAward(5, XpReason::ExerciseSolved), $this->calculator->forExercise(true));
    }

    public function test_a_wrong_exercise_takes_nothing(): void
    {
        $this->assertNull($this->calculator->forExercise(false));
    }

    public function test_a_solved_blocks_exercise_gives_less_than_writing(): void
    {
        $this->assertEquals(new XpAward(3, XpReason::ExerciseSolved), $this->calculator->forExercise(true, ExerciseFormat::Blocks));
    }

    public function test_a_solved_free_editor_exercise_gives_more(): void
    {
        $this->assertEquals(new XpAward(6, XpReason::ExerciseSolved), $this->calculator->forExercise(true, ExerciseFormat::Free));
    }

    public function test_the_help_used_is_taken_from_a_solved_exercise(): void
    {
        $this->assertEquals(new XpAward(1, XpReason::ExerciseSolved), $this->calculator->forExercise(true, ExerciseFormat::Blocks, helpXpSpent: 2));
    }

    public function test_help_that_costs_more_than_the_gain_takes_xp(): void
    {
        $this->assertEquals(new XpAward(-4, XpReason::ExerciseHelpUsed), $this->calculator->forExercise(true, ExerciseFormat::Blocks, helpXpSpent: 7));
    }

    public function test_a_wrong_exercise_with_help_takes_what_the_help_cost(): void
    {
        $this->assertEquals(new XpAward(-17, XpReason::ExerciseHelpUsed), $this->calculator->forExercise(false, ExerciseFormat::Blocks, helpXpSpent: 17));
    }

    public function test_a_mastered_topic_gives_a_bonus(): void
    {
        $this->assertEquals(new XpAward(30, XpReason::LessonMastered), $this->calculator->forLessonMastered());
    }

    public function test_a_passed_level_exam_gives_a_big_bonus(): void
    {
        $this->assertEquals(new XpAward(100, XpReason::LevelExamPassed), $this->calculator->forLevelExam(true));
    }

    public function test_a_failed_level_exam_takes_nothing(): void
    {
        $this->assertNull($this->calculator->forLevelExam(false));
    }

    public function test_the_balance_adds_the_award(): void
    {
        $this->assertSame(130, $this->calculator->balanceAfter(100, new XpAward(30, XpReason::ReviewPassed)));
    }

    public function test_the_balance_never_goes_below_zero(): void
    {
        $this->assertSame(0, $this->calculator->balanceAfter(10, new XpAward(-20, XpReason::ReviewFailed)));
    }

    public function test_a_passed_concept_answer_gains_like_a_passed_review_without_the_clean_approval_bonus(): void
    {
        $award = $this->calculator->forConceptAnswer(10.0, difficulty: 1);

        $this->assertSame([50, XpReason::ChallengePassed, 0], [$award->amount, $award->reason, $award->bonus]);
    }

    public function test_a_concept_answer_in_the_middle_is_neutral(): void
    {
        $this->assertSame([0, XpReason::ChallengeNeutral], [$this->calculator->forConceptAnswer(6.0, difficulty: 1)->amount, $this->calculator->forConceptAnswer(6.0, difficulty: 1)->reason]);
    }

    public function test_a_failed_concept_answer_loses_xp(): void
    {
        $award = $this->calculator->forConceptAnswer(3.0, difficulty: 1);

        $this->assertSame([-20, XpReason::ChallengeFailed], [$award->amount, $award->reason]);
    }
}
