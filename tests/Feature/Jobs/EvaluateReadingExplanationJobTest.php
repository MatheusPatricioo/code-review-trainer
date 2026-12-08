<?php

declare(strict_types=1);

namespace Tests\Feature\Jobs;

use App\Contracts\LlmClient;
use App\Enums\LlmTask;
use App\Enums\ReadingAttemptStatus;
use App\Enums\ReadingExerciseType;
use App\Exceptions\LlmRequestFailedException;
use App\Jobs\EvaluateReadingExplanationJob;
use App\Models\ReadingAttempt;
use App\UseCases\Reading\EvaluateReadingExplanationAgain;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use RuntimeException;
use Tests\Fakes\FakeLlmClient;
use Tests\Support\ReadingExamples;
use Tests\TestCase;

class EvaluateReadingExplanationJobTest extends TestCase
{
    use RefreshDatabase;

    private FakeLlmClient $llmClient;

    private ReadingAttempt $attempt;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
        config(['reading.explanation_pass_score' => 7.0]);
        $this->llmClient = new FakeLlmClient;
        $this->app->instance(LlmClient::class, $this->llmClient);

        $exercise = ReadingExamples::storedExercise([
            'type' => ReadingExerciseType::NameMismatch,
            'function_name' => 'averageOf',
            'expected_answer' => null,
            'reference_description' => 'Returns the sum of the numbers, not their average.',
            'sample_runs' => [['call' => 'averageOf([1, 2, 3])', 'result' => '6']],
        ]);

        $this->attempt = ReadingAttempt::query()->create([
            'reading_exercise_id' => $exercise->id,
            'answer' => 'It calculates the average of the numbers.',
            'duration_seconds' => 60,
            'status' => ReadingAttemptStatus::Evaluating,
        ]);
    }

    public function test_it_asks_the_local_correction_task_with_the_real_behavior_and_my_answer(): void
    {
        $this->llmClient->queueJsonResponse(['score' => 2, 'feedback' => 'Você descreveu o nome, não o corpo.']);

        $this->runJob();

        $request = $this->llmClient->receivedRequests()[0];
        $this->assertSame(LlmTask::CorrectReadingExplanation, $request->task);
        $this->assertStringContainsString('averageOf([1, 2, 3]) returned 6', $request->userPrompt);
        $this->assertStringContainsString('Returns the sum of the numbers', $request->userPrompt);
        $this->assertStringContainsString('It calculates the average of the numbers.', $request->userPrompt);
        $this->assertStringContainsString('function sumAll', $request->userPrompt);
    }

    public function test_an_explanation_with_a_high_score_is_right(): void
    {
        $this->llmClient->queueJsonResponse(['score' => 8, 'feedback' => 'Boa leitura.']);

        $this->runJob();

        $attempt = $this->attempt->fresh();
        $this->assertSame(ReadingAttemptStatus::Evaluated, $attempt->status);
        $this->assertTrue($attempt->is_correct);
        $this->assertSame(8.0, $attempt->score);
        $this->assertSame('Boa leitura.', $attempt->feedback);
        $this->assertSame('fake/fake-model', $attempt->evaluated_by);
    }

    public function test_an_explanation_below_the_pass_score_is_wrong(): void
    {
        $this->llmClient->queueJsonResponse(['score' => 6.5, 'feedback' => 'Faltou o detalhe.']);

        $this->runJob();

        $this->assertFalse($this->attempt->fresh()->is_correct);
    }

    public function test_an_invalid_answer_from_the_model_marks_the_evaluation_as_failed(): void
    {
        $this->llmClient->queueResponse('not json')->queueResponse('still not json');

        $this->runJob();

        $this->assertSame(ReadingAttemptStatus::EvaluationFailed, $this->attempt->fresh()->status);
    }

    public function test_an_unavailable_model_fails_the_job_so_it_runs_again(): void
    {
        $this->llmClient->queueFailure(new LlmRequestFailedException('Ollama is not running.'));

        $this->expectException(LlmRequestFailedException::class);

        $this->runJob();
    }

    public function test_the_last_failed_try_marks_the_evaluation_as_failed(): void
    {
        (new EvaluateReadingExplanationJob($this->attempt->id))->failed(new RuntimeException('Ollama is not running.'));

        $attempt = $this->attempt->fresh();
        $this->assertSame(ReadingAttemptStatus::EvaluationFailed, $attempt->status);
        $this->assertStringContainsString('Ollama is not running.', (string) $attempt->evaluation_error);
    }

    public function test_a_failed_evaluation_can_be_sent_again(): void
    {
        $this->attempt->update(['status' => ReadingAttemptStatus::EvaluationFailed, 'evaluation_error' => 'Timeout.']);

        $this->app->make(EvaluateReadingExplanationAgain::class)->execute($this->attempt);

        $this->assertSame(ReadingAttemptStatus::Evaluating, $this->attempt->fresh()->status);
        Queue::assertPushed(EvaluateReadingExplanationJob::class);
    }

    public function test_an_evaluated_attempt_is_not_sent_again(): void
    {
        $this->attempt->update(['status' => ReadingAttemptStatus::Evaluated]);

        $this->app->make(EvaluateReadingExplanationAgain::class)->execute($this->attempt);

        Queue::assertNothingPushed();
    }

    private function runJob(): void
    {
        $this->app->call([new EvaluateReadingExplanationJob($this->attempt->id), 'handle']);
    }
}
