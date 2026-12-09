<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Placement;

use App\Data\PlacementRound;
use App\Enums\Level;
use App\Enums\PlacementOutcome;
use App\Services\Placement\PlacementRules;
use PHPUnit\Framework\TestCase;

class PlacementRulesTest extends TestCase
{
    private PlacementRules $rules;

    protected function setUp(): void
    {
        parent::setUp();

        $this->rules = new PlacementRules(mostRightRatio: 0.8, partlyRightRatio: 0.5, difficultyWhenMostRight: 3, lightestDifficulty: 1);
    }

    public function test_five_of_five_starts_at_the_level_of_the_resume(): void
    {
        $decision = $this->rules->decide(new PlacementRound(1, Level::Dev3, 5, 5));

        $this->assertSame([PlacementOutcome::MostRight, Level::Dev3, 3], [$decision->outcome, $decision->startingLevel, $decision->startingDifficulty]);
    }

    public function test_four_of_five_also_starts_at_the_level_of_the_resume(): void
    {
        $decision = $this->rules->decide(new PlacementRound(1, Level::Dev2, 5, 4));

        $this->assertSame([Level::Dev2, 3], [$decision->startingLevel, $decision->startingDifficulty]);
    }

    public function test_three_of_five_starts_at_the_level_with_the_lightest_difficulty(): void
    {
        $decision = $this->rules->decide(new PlacementRound(1, Level::Dev2, 5, 3));

        $this->assertSame([PlacementOutcome::PartlyRight, Level::Dev2, 1], [$decision->outcome, $decision->startingLevel, $decision->startingDifficulty]);
    }

    public function test_two_of_five_asks_a_round_of_the_level_below(): void
    {
        $decision = $this->rules->decide(new PlacementRound(1, Level::Dev3, 5, 2));

        $this->assertSame([false, Level::Dev2], [$decision->isFinal(), $decision->nextRoundLevel]);
    }

    public function test_both_follow_up_questions_right_start_at_that_level(): void
    {
        $decision = $this->rules->decide(new PlacementRound(2, Level::Dev2, 2, 2));

        $this->assertSame([Level::Dev2, 3], [$decision->startingLevel, $decision->startingDifficulty]);
    }

    public function test_one_of_two_follow_up_questions_right_starts_at_the_lightest_difficulty(): void
    {
        $decision = $this->rules->decide(new PlacementRound(2, Level::Dev2, 2, 1));

        $this->assertSame([Level::Dev2, 1], [$decision->startingLevel, $decision->startingDifficulty]);
    }

    public function test_no_follow_up_question_right_goes_down_again(): void
    {
        $this->assertSame(Level::Dev1, $this->rules->decide(new PlacementRound(2, Level::Dev2, 2, 0))->nextRoundLevel);
    }

    public function test_failing_dev_1_asks_code_reading_questions(): void
    {
        $this->assertSame(Level::Reading, $this->rules->decide(new PlacementRound(1, Level::Dev1, 5, 1))->nextRoundLevel);
    }

    public function test_reading_the_code_right_starts_dev_1_at_the_lightest_difficulty(): void
    {
        $decision = $this->rules->decide(new PlacementRound(2, Level::Reading, 2, 2));

        $this->assertSame([PlacementOutcome::ReadingPassed, Level::Dev1, 1], [$decision->outcome, $decision->startingLevel, $decision->startingDifficulty]);
    }

    public function test_failing_the_code_reading_starts_at_the_reading_level(): void
    {
        $decision = $this->rules->decide(new PlacementRound(2, Level::Reading, 2, 1));

        $this->assertSame([PlacementOutcome::ReadingFailed, Level::Reading, 1], [$decision->outcome, $decision->startingLevel, $decision->startingDifficulty]);
    }

    public function test_failing_ai_applied_asks_a_round_of_ai_fundamentals(): void
    {
        $this->assertSame(Level::AiFundamentals, $this->rules->decide(new PlacementRound(1, Level::AiApplied, 5, 1))->nextRoundLevel);
    }

    public function test_failing_ai_fundamentals_starts_there_at_the_lightest_difficulty_without_a_reading_round(): void
    {
        $decision = $this->rules->decide(new PlacementRound(2, Level::AiFundamentals, 2, 0));

        $this->assertSame([PlacementOutcome::FirstStageMissed, Level::AiFundamentals, 1], [$decision->outcome, $decision->startingLevel, $decision->startingDifficulty]);
    }
}
