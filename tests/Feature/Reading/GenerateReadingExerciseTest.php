<?php

declare(strict_types=1);

namespace Tests\Feature\Reading;

use App\Contracts\CodeRunner;
use App\Contracts\LlmClient;
use App\Data\CodeRunResult;
use App\Enums\LlmTask;
use App\Enums\ReadingExerciseStatus;
use App\Enums\ReadingExerciseType;
use App\Exceptions\InvalidLlmResponseException;
use App\Models\ReadingExercise;
use App\UseCases\Reading\GenerateReadingExercise;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Fakes\FakeCodeRunner;
use Tests\Fakes\FakeLlmClient;
use Tests\Support\ReadingExamples;
use Tests\TestCase;

class GenerateReadingExerciseTest extends TestCase
{
    use RefreshDatabase;

    private FakeLlmClient $llmClient;

    private FakeCodeRunner $codeRunner;

    private GenerateReadingExercise $generate;

    protected function setUp(): void
    {
        parent::setUp();

        config(['reading.neutral_names' => ['functionA']]);

        $this->llmClient = new FakeLlmClient;
        $this->codeRunner = new FakeCodeRunner;
        $this->app->instance(LlmClient::class, $this->llmClient);
        $this->app->instance(CodeRunner::class, $this->codeRunner);
        $this->generate = $this->app->make(GenerateReadingExercise::class);
    }

    public function test_the_answer_of_an_execution_exercise_comes_from_the_code_runner(): void
    {
        $this->llmClient->queueJsonResponse([...ReadingExamples::generatorPayload(ReadingExerciseType::PredictOutput), 'expected_answer' => '999']);
        $this->queueTracedRun('6', [[3, ['total' => '0']], [7, ['total' => '6']]]);

        $exercise = $this->generate->execute(ReadingExamples::specification(ReadingExerciseType::PredictOutput));

        $this->assertSame(ReadingExerciseStatus::Ready, $exercise->status);
        $this->assertSame('6', $exercise->expected_answer);
    }

    public function test_it_runs_the_traced_program_with_the_call(): void
    {
        $this->llmClient->queueJsonResponse(ReadingExamples::generatorPayload(ReadingExerciseType::PredictOutput));
        $this->queueTracedRun('6', []);

        $this->generate->execute(ReadingExamples::specification(ReadingExerciseType::PredictOutput));

        $program = $this->codeRunner->receivedPrograms()[0];
        $this->assertStringContainsString('__TraceRecorder::step(', $program);
        $this->assertStringContainsString('sumAll([1, 2, 3])', $program);
    }

    public function test_it_stores_the_exercise_with_its_trace_and_question(): void
    {
        $this->llmClient->queueJsonResponse(ReadingExamples::generatorPayload(ReadingExerciseType::CountIterations));
        $this->queueTracedRun('6', [[5, ['total' => '1']], [5, ['total' => '3']], [5, ['total' => '6']]]);

        $exercise = $this->generate->execute(ReadingExamples::specification(ReadingExerciseType::CountIterations))->fresh();

        $this->assertSame(ReadingExerciseType::CountIterations, $exercise->type);
        $this->assertSame('loops_and_arrays', $exercise->construct);
        $this->assertSame(2, $exercise->stage);
        $this->assertSame(8, $exercise->line_count);
        $this->assertSame('sumAll', $exercise->function_name);
        $this->assertSame('Quantas vezes a linha 5 roda nesta chamada?', $exercise->question);
        $this->assertSame('3', $exercise->expected_answer);
        $this->assertSame(3, $exercise->executionTrace()->timesExecuted(5));
        $this->assertSame('fake/fake-model', $exercise->generated_by);
    }

    public function test_the_answer_of_a_trace_exercise_is_the_traced_value(): void
    {
        $this->llmClient->queueJsonResponse(ReadingExamples::generatorPayload(ReadingExerciseType::TraceVariable));
        $this->queueTracedRun('6', [[5, ['total' => '1']], [5, ['total' => '3']], [5, ['total' => '6']]]);

        $exercise = $this->generate->execute(ReadingExamples::specification(ReadingExerciseType::TraceVariable));

        $this->assertSame('3', $exercise->expected_answer);
    }

    public function test_code_that_fails_to_run_is_rejected(): void
    {
        $this->llmClient->queueJsonResponse(ReadingExamples::generatorPayload(ReadingExerciseType::PredictOutput));
        $this->codeRunner->queueError('PHP Fatal error: Uncaught TypeError');

        $exercise = $this->generate->execute(ReadingExamples::specification(ReadingExerciseType::PredictOutput));

        $this->assertSame(ReadingExerciseStatus::Rejected, $exercise->status);
        $this->assertStringContainsString('Uncaught TypeError', (string) $exercise->rejection_reason);
    }

    public function test_code_that_runs_too_long_is_rejected(): void
    {
        $this->llmClient->queueJsonResponse(ReadingExamples::generatorPayload(ReadingExerciseType::PredictOutput));
        $this->codeRunner->queueTimeout();

        $exercise = $this->generate->execute(ReadingExamples::specification(ReadingExerciseType::PredictOutput));

        $this->assertSame(ReadingExerciseStatus::Rejected, $exercise->status);
        $this->assertStringContainsString('time limit', (string) $exercise->rejection_reason);
    }

    public function test_an_ambiguous_run_is_rejected(): void
    {
        $this->llmClient->queueJsonResponse(ReadingExamples::generatorPayload(ReadingExerciseType::WhichBranch));
        $this->queueTracedRun("'negative'", [[4, []], [6, []]]);

        $exercise = $this->generate->execute(ReadingExamples::specification(ReadingExerciseType::WhichBranch));

        $this->assertSame(ReadingExerciseStatus::Rejected, $exercise->status);
        $this->assertStringContainsString('Exactly one candidate line', (string) $exercise->rejection_reason);
    }

    public function test_an_exercise_that_breaks_a_php_rule_is_rejected_without_running(): void
    {
        $this->llmClient->queueJsonResponse(ReadingExamples::generatorPayload(ReadingExerciseType::PredictOutput));

        $exercise = $this->generate->execute(ReadingExamples::specification(ReadingExerciseType::PredictOutput, stage: 5));

        $this->assertSame(ReadingExerciseStatus::Rejected, $exercise->status);
        $this->assertSame([], $this->codeRunner->receivedPrograms());
    }

    public function test_an_invalid_generator_answer_saves_nothing(): void
    {
        $this->llmClient->queueResponse('not json')->queueResponse('still not json');

        $this->assertThrows(
            fn () => $this->generate->execute(ReadingExamples::specification(ReadingExerciseType::PredictOutput)),
            InvalidLlmResponseException::class,
        );

        $this->assertSame(0, ReadingExercise::query()->count());
    }

    public function test_an_explanation_exercise_runs_the_samples_and_asks_the_validator_with_the_real_outputs(): void
    {
        $this->llmClient->queueJsonResponse(ReadingExamples::generatorPayload(ReadingExerciseType::ExplainFunction));
        $this->queueSampleRun('6')->queueSampleRun('0');
        $this->llmClient->queueJsonResponse(['description_is_accurate' => true, 'name_matches_behavior' => false, 'problems' => '']);

        $this->generate->execute(ReadingExamples::specification(ReadingExerciseType::ExplainFunction));

        $validatorRequest = $this->llmClient->receivedRequests()[1];
        $this->assertSame(LlmTask::CheckFunctionDescription, $validatorRequest->task);
        $this->assertStringContainsString('functionA([1, 2, 3]) returned 6', $validatorRequest->userPrompt);
        $this->assertStringContainsString('functionA([]) returned 0', $validatorRequest->userPrompt);
        $this->assertStringContainsString('Adds all the numbers', $validatorRequest->userPrompt);
    }

    public function test_a_checked_explanation_exercise_is_ready_with_its_reference_and_a_neutral_name(): void
    {
        $this->llmClient->queueJsonResponse(ReadingExamples::generatorPayload(ReadingExerciseType::ExplainFunction));
        $this->queueSampleRun('6')->queueSampleRun('0');
        $this->llmClient->queueJsonResponse(['description_is_accurate' => true, 'name_matches_behavior' => false, 'problems' => '']);

        $exercise = $this->generate->execute(ReadingExamples::specification(ReadingExerciseType::ExplainFunction))->fresh();

        $this->assertSame(ReadingExerciseStatus::Ready, $exercise->status);
        $this->assertSame('functionA', $exercise->function_name);
        $this->assertStringNotContainsString('sumAll', $exercise->code);
        $this->assertStringContainsString('Adds all the numbers', (string) $exercise->reference_description);
        $this->assertEquals([['call' => 'functionA([1, 2, 3])', 'result' => '6'], ['call' => 'functionA([])', 'result' => '0']], $exercise->sample_runs);
        $this->assertStringStartsWith('groq/', (string) $exercise->validated_by);
        $this->assertNull($exercise->executionTrace());
    }

    public function test_an_explanation_exercise_with_an_inaccurate_description_is_rejected(): void
    {
        $this->llmClient->queueJsonResponse(ReadingExamples::generatorPayload(ReadingExerciseType::ExplainFunction));
        $this->queueSampleRun('6')->queueSampleRun('0');
        $this->llmClient->queueJsonResponse(['description_is_accurate' => false, 'name_matches_behavior' => false, 'problems' => 'It ignores negative numbers.']);

        $exercise = $this->generate->execute(ReadingExamples::specification(ReadingExerciseType::ExplainFunction));

        $this->assertSame(ReadingExerciseStatus::Rejected, $exercise->status);
        $this->assertStringContainsString('It ignores negative numbers.', (string) $exercise->rejection_reason);
    }

    public function test_a_name_mismatch_exercise_whose_name_matches_the_behavior_is_rejected(): void
    {
        $this->llmClient->queueJsonResponse(ReadingExamples::generatorPayload(ReadingExerciseType::NameMismatch));
        $this->queueSampleRun('6')->queueSampleRun('0');
        $this->llmClient->queueJsonResponse(['description_is_accurate' => true, 'name_matches_behavior' => true, 'problems' => '']);

        $exercise = $this->generate->execute(ReadingExamples::specification(ReadingExerciseType::NameMismatch));

        $this->assertSame(ReadingExerciseStatus::Rejected, $exercise->status);
        $this->assertStringContainsString('not misleading', (string) $exercise->rejection_reason);
    }

    public function test_a_name_mismatch_exercise_with_a_misleading_name_is_ready(): void
    {
        $this->llmClient->queueJsonResponse(ReadingExamples::generatorPayload(ReadingExerciseType::NameMismatch));
        $this->queueSampleRun('6')->queueSampleRun('0');
        $this->llmClient->queueJsonResponse(['description_is_accurate' => true, 'name_matches_behavior' => false, 'problems' => '']);

        $exercise = $this->generate->execute(ReadingExamples::specification(ReadingExerciseType::NameMismatch));

        $this->assertSame(ReadingExerciseStatus::Ready, $exercise->status);
        $this->assertSame('averageOf', $exercise->function_name);
    }

    public function test_an_explanation_exercise_whose_sample_fails_is_rejected_before_the_validator(): void
    {
        $this->llmClient->queueJsonResponse(ReadingExamples::generatorPayload(ReadingExerciseType::ExplainFunction));
        $this->codeRunner->queueError('PHP Fatal error: Uncaught DivisionByZeroError');

        $exercise = $this->generate->execute(ReadingExamples::specification(ReadingExerciseType::ExplainFunction));

        $this->assertSame(ReadingExerciseStatus::Rejected, $exercise->status);
        $this->assertCount(1, $this->llmClient->receivedRequests());
    }

    /**
     * @param  list<array{0: int, 1: array<string, string>}>  $steps
     */
    private function queueTracedRun(string $resultExport, array $steps): void
    {
        $this->codeRunner->queueResponder(fn (string $program): CodeRunResult => ReadingExamples::tracedRunResult($program, $resultExport, $steps));
    }

    private function queueSampleRun(string $resultExport): self
    {
        $this->codeRunner->queueOutput(json_encode(['export' => $resultExport, 'json' => $resultExport], JSON_THROW_ON_ERROR));

        return $this;
    }
}
