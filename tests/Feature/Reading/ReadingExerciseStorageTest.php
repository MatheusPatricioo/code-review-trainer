<?php

declare(strict_types=1);

namespace Tests\Feature\Reading;

use App\Data\ExecutionStep;
use App\Data\ExecutionTrace;
use App\Enums\ReadingAttemptStatus;
use App\Enums\ReadingExerciseStatus;
use App\Enums\ReadingExerciseType;
use App\Models\ReadingAttempt;
use App\Models\ReadingExercise;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReadingExerciseStorageTest extends TestCase
{
    use RefreshDatabase;

    private ReadingExercise $exercise;

    protected function setUp(): void
    {
        parent::setUp();

        $this->exercise = ReadingExercise::query()->create([
            'type' => ReadingExerciseType::TraceVariable,
            'construct' => 'loops_and_arrays',
            'stage' => 2,
            'line_count' => 7,
            'function_name' => 'sumAll',
            'code' => "function sumAll(array \$numbers): int\n{\n    return 0;\n}",
            'call_expression' => 'sumAll([1, 2])',
            'question' => 'Qual o valor de $total depois da linha 5, na 2ª vez que ela roda?',
            'question_details' => ['variable' => 'total', 'line' => 5, 'occurrence' => 2],
            'expected_answer' => '3',
            'execution_trace' => (new ExecutionTrace([new ExecutionStep(5, 'sumAll', 1, ['total' => '3'])], truncated: false))->toArray(),
            'status' => ReadingExerciseStatus::Ready,
            'generated_by' => 'gemini/model',
        ]);
    }

    public function test_it_reads_the_stored_trace_back(): void
    {
        $trace = $this->exercise->fresh()->executionTrace();

        $this->assertSame('3', $trace->valueAt('total', line: 5, occurrence: 1));
    }

    public function test_an_explanation_exercise_has_no_trace(): void
    {
        $this->exercise->update(['execution_trace' => null]);

        $this->assertNull($this->exercise->fresh()->executionTrace());
    }

    public function test_it_reads_the_question_details_back(): void
    {
        $this->assertEquals(['variable' => 'total', 'line' => 5, 'occurrence' => 2], $this->exercise->fresh()->question_details);
    }

    public function test_the_right_answer_and_the_trace_never_leave_as_array_or_json(): void
    {
        $this->exercise->update(['reference_description' => 'Adds the numbers.', 'sample_runs' => [['call' => 'sumAll([1])', 'result' => '1']]]);

        $serialized = $this->exercise->fresh()->toJson();

        foreach (['expected_answer', 'expected_json', 'execution_trace', 'sample_runs', 'reference_description'] as $hidden) {
            $this->assertStringNotContainsString($hidden, $serialized);
        }
    }

    public function test_an_exercise_is_not_answered_before_its_attempt(): void
    {
        $this->assertFalse($this->exercise->isAnswered());
    }

    public function test_an_exercise_is_answered_once_it_has_an_attempt(): void
    {
        $this->attempt();

        $this->assertTrue($this->exercise->fresh()->isAnswered());
    }

    public function test_an_attempt_belongs_to_its_exercise(): void
    {
        $attempt = $this->attempt();

        $this->assertTrue($attempt->exercise->is($this->exercise));
    }

    public function test_deleting_an_exercise_deletes_its_attempt(): void
    {
        $this->attempt();

        $this->exercise->delete();

        $this->assertSame(0, ReadingAttempt::query()->count());
    }

    private function attempt(): ReadingAttempt
    {
        return ReadingAttempt::query()->create([
            'reading_exercise_id' => $this->exercise->id,
            'answer' => '3',
            'is_correct' => true,
            'duration_seconds' => 40,
            'is_warm_up' => false,
            'status' => ReadingAttemptStatus::Evaluated,
        ]);
    }
}
