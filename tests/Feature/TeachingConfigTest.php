<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\ExerciseType;
use Tests\TestCase;

class TeachingConfigTest extends TestCase
{
    public function test_a_round_has_five_exercises(): void
    {
        $this->assertSame(5, config('teaching.exercises_per_round'));
    }

    public function test_at_least_three_exercises_of_a_round_are_code(): void
    {
        $this->assertSame(3, config('teaching.min_code_exercises'));
    }

    public function test_the_minimum_of_code_exercises_fits_in_a_round(): void
    {
        $this->assertLessThanOrEqual(config('teaching.exercises_per_round'), config('teaching.min_code_exercises'));
    }

    public function test_every_generated_type_is_a_known_exercise_type(): void
    {
        foreach (config('teaching.generated_types') as $type) {
            $this->assertNotNull(ExerciseType::tryFrom($type), "Unknown exercise type {$type}.");
        }
    }

    public function test_reading_exercises_are_not_generated_by_the_teaching_prompt(): void
    {
        $this->assertNotContains(ExerciseType::Reading->value, config('teaching.generated_types'));
    }

    public function test_mastery_needs_four_right_with_the_last_two_in_a_row(): void
    {
        $this->assertSame(['required_correct' => 4, 'final_streak' => 2, 'max_attempts_to_count' => 2], config('teaching.mastery'));
    }

    public function test_the_solution_is_shown_after_three_wrong_attempts(): void
    {
        $this->assertSame(3, config('teaching.max_attempts'));
    }

    public function test_the_consolidated_summary_comes_after_three_failed_reviews_in_a_row(): void
    {
        $this->assertSame(3, config('teaching.consolidated_after_failures'));
    }

    public function test_the_ramp_starts_two_difficulties_below_the_failed_pull_request(): void
    {
        $this->assertSame(2, config('teaching.ramp_steps_below'));
    }

    public function test_a_round_lists_one_type_per_exercise(): void
    {
        $this->assertCount(config('teaching.exercises_per_round'), config('teaching.round_types'));
    }

    public function test_the_round_has_the_minimum_of_code_exercises(): void
    {
        $codeTypes = array_filter(config('teaching.round_types'), fn (string $type): bool => ExerciseType::from($type)->isCode());

        $this->assertGreaterThanOrEqual(config('teaching.min_code_exercises'), count($codeTypes));
    }

    public function test_the_round_has_a_non_code_exercise_to_become_reading(): void
    {
        $this->assertContains(ExerciseType::Concept->value, config('teaching.round_types'));
    }
}
