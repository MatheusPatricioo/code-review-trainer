<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Levels;

use App\Services\Levels\ReadingExamComposer;
use Tests\TestCase;

class ReadingExamComposerTest extends TestCase
{
    private ReadingExamComposer $composer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->composer = new ReadingExamComposer(coreSize: 4, adaptiveSize: 2);
    }

    public function test_the_core_goes_through_the_unlocked_constructs(): void
    {
        $this->assertSame(['conditionals', 'loops_and_arrays', 'recursion', 'conditionals'], $this->composer->compose(['conditionals', 'loops_and_arrays', 'recursion'], [])->coreConstructs);
    }

    public function test_the_adaptive_part_takes_the_weakest_constructs_first(): void
    {
        $plan = $this->composer->compose(['conditionals', 'loops_and_arrays', 'recursion'], ['conditionals' => 0.9, 'loops_and_arrays' => 0.5, 'recursion' => 0.7]);

        $this->assertSame(['loops_and_arrays', 'recursion'], $plan->adaptiveConstructs);
    }

    public function test_a_construct_without_attempts_fills_the_adaptive_part_after_the_weak_ones(): void
    {
        $plan = $this->composer->compose(['conditionals', 'loops_and_arrays'], ['loops_and_arrays' => 0.6]);

        $this->assertSame(['loops_and_arrays', 'conditionals'], $plan->adaptiveConstructs);
    }

    public function test_a_construct_that_is_not_unlocked_stays_out_of_the_adaptive_part(): void
    {
        $plan = $this->composer->compose(['conditionals', 'loops_and_arrays'], ['recursion' => 0.1, 'conditionals' => 0.8, 'loops_and_arrays' => 0.9]);

        $this->assertSame(['conditionals', 'loops_and_arrays'], $plan->adaptiveConstructs);
    }

    public function test_with_one_construct_the_adaptive_part_repeats_it(): void
    {
        $this->assertSame(['conditionals', 'conditionals'], $this->composer->compose(['conditionals'], [])->adaptiveConstructs);
    }
}
