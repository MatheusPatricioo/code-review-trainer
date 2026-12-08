<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Teaching;

use App\Data\ExerciseSlot;
use App\Enums\ExerciseType;
use App\Services\Teaching\LessonRoundPlanner;
use Tests\TestCase;

class LessonRoundPlannerTest extends TestCase
{
    private LessonRoundPlanner $planner;

    protected function setUp(): void
    {
        parent::setUp();

        $this->planner = new LessonRoundPlanner;
    }

    public function test_a_round_has_five_exercises_in_order(): void
    {
        $slots = $this->planner->plan(failedDifficulty: 3, misreadCode: false);

        $this->assertSame([1, 2, 3, 4, 5], array_map(fn (ExerciseSlot $slot): int => $slot->position, $slots));
    }

    public function test_at_least_three_exercises_are_code(): void
    {
        $slots = $this->planner->plan(failedDifficulty: 3, misreadCode: false);

        $this->assertGreaterThanOrEqual(3, count(array_filter($slots, fn (ExerciseSlot $slot): bool => $slot->type->isCode())));
    }

    public function test_the_types_follow_the_configured_round(): void
    {
        $slots = $this->planner->plan(failedDifficulty: 3, misreadCode: false);

        $this->assertSame(
            [ExerciseType::Concept, ExerciseType::CompleteCode, ExerciseType::FixCode, ExerciseType::WriteTest, ExerciseType::FixCode],
            array_map(fn (ExerciseSlot $slot): ExerciseType => $slot->type, $slots),
        );
    }

    public function test_the_difficulty_rises_from_two_below_to_the_failed_pull_request(): void
    {
        $this->assertSame([1, 2, 2, 3, 3], $this->difficulties($this->planner->plan(failedDifficulty: 3, misreadCode: false)));
    }

    public function test_the_difficulty_of_a_hard_pull_request_starts_lower_and_ends_at_it(): void
    {
        $this->assertSame([3, 4, 4, 5, 5], $this->difficulties($this->planner->plan(failedDifficulty: 5, misreadCode: false)));
    }

    public function test_the_difficulty_never_goes_below_one(): void
    {
        $this->assertSame([1, 1, 1, 1, 1], $this->difficulties($this->planner->plan(failedDifficulty: 1, misreadCode: false)));
    }

    public function test_a_misread_code_mistake_turns_the_first_non_code_exercise_into_reading(): void
    {
        $slots = $this->planner->plan(failedDifficulty: 3, misreadCode: true);

        $this->assertSame(ExerciseType::Reading, $slots[0]->type);
        $this->assertGreaterThanOrEqual(3, count(array_filter($slots, fn (ExerciseSlot $slot): bool => $slot->type->isCode())));
    }

    public function test_without_a_misread_code_mistake_there_is_no_reading_exercise(): void
    {
        $slots = $this->planner->plan(failedDifficulty: 3, misreadCode: false);

        $this->assertNotContains(ExerciseType::Reading, array_map(fn (ExerciseSlot $slot): ExerciseType => $slot->type, $slots));
    }

    /**
     * @param  list<ExerciseSlot>  $slots
     * @return list<int>
     */
    private function difficulties(array $slots): array
    {
        return array_map(fn (ExerciseSlot $slot): int => $slot->difficulty, $slots);
    }
}
