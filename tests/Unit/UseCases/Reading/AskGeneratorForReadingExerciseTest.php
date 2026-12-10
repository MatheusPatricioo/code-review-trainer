<?php

declare(strict_types=1);

namespace Tests\Unit\UseCases\Reading;

use App\Contracts\LlmClient;
use App\Data\ReadingExerciseSpecification;
use App\Enums\LlmTask;
use App\Enums\ReadingExerciseType;
use App\Exceptions\InvalidLlmResponseException;
use App\UseCases\Reading\AskGeneratorForReadingExercise;
use Tests\Fakes\FakeLlmClient;
use Tests\Support\ReadingExamples;
use Tests\TestCase;

class AskGeneratorForReadingExerciseTest extends TestCase
{
    private FakeLlmClient $llmClient;

    private AskGeneratorForReadingExercise $askGenerator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->llmClient = new FakeLlmClient;
        $this->app->instance(LlmClient::class, $this->llmClient);
        $this->askGenerator = $this->app->make(AskGeneratorForReadingExercise::class);
    }

    public function test_it_sends_the_reading_generation_task(): void
    {
        $this->llmClient->queueJsonResponse(ReadingExamples::generatorPayload(ReadingExerciseType::PredictOutput));

        $this->askGenerator->execute(ReadingExamples::specification(ReadingExerciseType::PredictOutput));

        $this->assertSame(LlmTask::GenerateReadingExercise, $this->llmClient->receivedRequests()[0]->task);
    }

    public function test_it_tells_the_generator_the_type_construct_size_and_shape(): void
    {
        $this->llmClient->queueJsonResponse(ReadingExamples::generatorPayload(ReadingExerciseType::PredictOutput));

        $this->askGenerator->execute(ReadingExamples::specification(ReadingExerciseType::PredictOutput, stage: 2));

        $systemPrompt = $this->llmClient->receivedRequests()[0]->systemPrompt;
        $this->assertStringContainsString('Exercise type: predict_output', $systemPrompt);
        $this->assertStringContainsString('Focus: loops and arrays', $systemPrompt);
        $this->assertStringContainsString('between 5 and 12 non-empty lines', $systemPrompt);
        $this->assertStringContainsString('Shape: one top-level function', $systemPrompt);
    }

    public function test_the_reading_mode_asks_for_no_topic(): void
    {
        $this->llmClient->queueJsonResponse(ReadingExamples::generatorPayload(ReadingExerciseType::PredictOutput));

        $this->askGenerator->execute(ReadingExamples::specification(ReadingExerciseType::PredictOutput));

        $this->assertStringNotContainsString('Topic:', $this->llmClient->receivedRequests()[0]->systemPrompt);
    }

    public function test_a_lesson_asks_for_code_about_its_topic(): void
    {
        $this->llmClient->queueJsonResponse(ReadingExamples::generatorPayload(ReadingExerciseType::PredictOutput));

        $this->askGenerator->execute(new ReadingExerciseSpecification(ReadingExerciseType::PredictOutput, 'loops_and_arrays', 2, 'security / sql_injection'));

        $this->assertStringContainsString('Topic: security / sql_injection.', $this->llmClient->receivedRequests()[0]->systemPrompt);
    }

    public function test_it_asks_for_a_class_at_the_class_stage(): void
    {
        $this->llmClient->queueJsonResponse(ReadingExamples::generatorPayload(ReadingExerciseType::PredictOutput));

        $this->askGenerator->execute(ReadingExamples::specification(ReadingExerciseType::PredictOutput, stage: 6));

        $this->assertStringContainsString('Shape: one small class', $this->llmClient->receivedRequests()[0]->systemPrompt);
    }

    public function test_it_returns_the_located_parts_of_a_trace_exercise(): void
    {
        $this->llmClient->queueJsonResponse(ReadingExamples::generatorPayload(ReadingExerciseType::TraceVariable));

        $generated = $this->askGenerator->execute(ReadingExamples::specification(ReadingExerciseType::TraceVariable));

        $this->assertSame('total', $generated->variable);
        $this->assertSame('$total += $number;', $generated->lineExcerpt);
        $this->assertSame(2, $generated->occurrence);
        $this->assertSame('fake/fake-model', $generated->generatedBy);
    }

    public function test_it_returns_the_reference_and_samples_of_an_explanation_exercise(): void
    {
        $this->llmClient->queueJsonResponse(ReadingExamples::generatorPayload(ReadingExerciseType::ExplainFunction));

        $generated = $this->askGenerator->execute(ReadingExamples::specification(ReadingExerciseType::ExplainFunction));

        $this->assertStringContainsString('Adds all the numbers', (string) $generated->referenceDescription);
        $this->assertSame(['sumAll([1, 2, 3])', 'sumAll([])'], $generated->sampleCalls);
    }

    public function test_it_ignores_an_answer_the_generator_volunteers(): void
    {
        $this->llmClient->queueJsonResponse([...ReadingExamples::generatorPayload(ReadingExerciseType::PredictOutput), 'expected_answer' => '999']);

        $generated = $this->askGenerator->execute(ReadingExamples::specification(ReadingExerciseType::PredictOutput));

        $this->assertObjectNotHasProperty('expectedAnswer', $generated);
    }

    public function test_it_refuses_a_which_branch_exercise_with_a_single_branch(): void
    {
        $payload = [...ReadingExamples::generatorPayload(ReadingExerciseType::WhichBranch), 'branch_excerpts' => ["return 'zero';"]];
        $this->llmClient->queueJsonResponse($payload)->queueJsonResponse($payload);

        $this->expectException(InvalidLlmResponseException::class);

        $this->askGenerator->execute(ReadingExamples::specification(ReadingExerciseType::WhichBranch));
    }

    public function test_it_refuses_a_trace_exercise_without_the_variable(): void
    {
        $payload = ReadingExamples::generatorPayload(ReadingExerciseType::TraceVariable);
        unset($payload['variable']);
        $this->llmClient->queueJsonResponse($payload)->queueJsonResponse($payload);

        $this->expectException(InvalidLlmResponseException::class);

        $this->askGenerator->execute(ReadingExamples::specification(ReadingExerciseType::TraceVariable));
    }

    public function test_it_refuses_an_execution_exercise_without_a_call(): void
    {
        $payload = [...ReadingExamples::generatorPayload(ReadingExerciseType::PredictOutput), 'call_expression' => null];
        $this->llmClient->queueJsonResponse($payload)->queueJsonResponse($payload);

        $this->expectException(InvalidLlmResponseException::class);

        $this->askGenerator->execute(ReadingExamples::specification(ReadingExerciseType::PredictOutput));
    }
}
