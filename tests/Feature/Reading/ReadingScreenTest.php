<?php

declare(strict_types=1);

namespace Tests\Feature\Reading;

use App\Models\ReadingExercise;
use App\Models\ReadingLevelPassage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia;
use Tests\Support\ReadingExamples;
use Tests\TestCase;

class ReadingScreenTest extends TestCase
{
    use RefreshDatabase;

    private ReadingExercise $exercise;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
        config(['reading.warm_up_size' => 2]);

        $this->exercise = ReadingExamples::storedExercise([
            'expected_answer' => '6',
            'expected_json' => '6',
            'execution_trace' => ['steps' => [
                ['line' => 3, 'function' => 'sumAll', 'depth' => 1, 'variables' => ['numbers' => '[1, 2, 3]', 'total' => '0']],
                ['line' => 5, 'function' => 'sumAll', 'depth' => 1, 'variables' => ['numbers' => '[1, 2, 3]', 'total' => 'TOTAL_AFTER_FIRST_RUN_1', 'number' => '1']],
            ], 'truncated' => false],
        ]);
    }

    public function test_the_exercise_page_has_the_timer(): void
    {
        $this->get(route('reading.show', $this->exercise))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('idleLimitSeconds', (int) config('review.idle_limit_seconds'))
            ->etc());
    }

    public function test_a_wrong_answer_shows_the_step_by_step_with_the_variable_values(): void
    {
        $this->answer($this->exercise, '7');

        $this->get(route('reading.show', $this->exercise))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('result.trace.open', true)
            ->where('result.trace.steps.1.code', '$total += $number;')
            ->where('result.trace.steps.1.variables', fn (Collection $variables): bool => $variables->contains('$total = TOTAL_AFTER_FIRST_RUN_1'))
            ->etc());
    }

    public function test_a_right_answer_keeps_the_step_by_step_folded(): void
    {
        $this->answer($this->exercise, '6');

        $this->get(route('reading.show', $this->exercise))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('result.trace.open', false)
            ->etc());
    }

    public function test_a_training_answer_is_not_a_warm_up(): void
    {
        $this->answer($this->exercise, '6');

        $this->assertFalse($this->exercise->attempt()->sole()->is_warm_up);
    }

    public function test_an_answer_during_a_warm_up_is_marked_as_warm_up(): void
    {
        $this->post(route('reading.warm-up'))->assertRedirect(route('reading.show', $this->exercise));

        $this->answer($this->exercise, '6');

        $this->assertTrue($this->exercise->attempt()->sole()->is_warm_up);
    }

    public function test_the_page_shows_the_warm_up_progress(): void
    {
        $this->post(route('reading.warm-up'));
        $this->answer($this->exercise, '6');

        $this->get(route('reading.show', $this->exercise))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('warmUp', ['answered' => 1, 'size' => 2])
            ->etc());
    }

    public function test_the_warm_up_ends_after_its_size(): void
    {
        $second = ReadingExamples::storedExercise();
        $third = ReadingExamples::storedExercise();
        $this->post(route('reading.warm-up'));

        $this->answer($this->exercise, '6');
        $this->answer($second, '6');
        $this->get(route('reading.show', $second))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('warmUpFinished', 2)
            ->etc());
        $this->answer($third, '6');

        $this->assertFalse($third->attempt()->sole()->is_warm_up);
    }

    public function test_after_passing_to_dev_1_every_reading_answer_is_a_warm_up(): void
    {
        ReadingLevelPassage::query()->create(['attempts_count' => 30, 'recent_accuracy' => 0.9, 'construct_accuracies' => [], 'explanation_average' => 8]);

        $this->answer($this->exercise, '6');

        $this->assertTrue($this->exercise->attempt()->sole()->is_warm_up);
    }

    private function answer(ReadingExercise $exercise, string $answer): void
    {
        $this->post(route('reading.answer', $exercise), ['answer' => $answer, 'duration_seconds' => 30]);
    }
}
