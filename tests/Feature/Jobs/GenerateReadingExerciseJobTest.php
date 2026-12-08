<?php

declare(strict_types=1);

namespace Tests\Feature\Jobs;

use App\Contracts\CodeRunner;
use App\Contracts\LlmClient;
use App\Data\ReadingExerciseSpecification;
use App\Enums\ReadingExerciseStatus;
use App\Enums\ReadingExerciseType;
use App\Jobs\GenerateReadingExerciseJob;
use App\Jobs\Middleware\RetryWhenLlmRateLimited;
use App\Models\ReadingExercise;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\Fakes\FakeCodeRunner;
use Tests\Fakes\FakeLlmClient;
use Tests\Support\ReadingExamples;
use Tests\TestCase;

class GenerateReadingExerciseJobTest extends TestCase
{
    use RefreshDatabase;

    private FakeLlmClient $llmClient;

    private FakeCodeRunner $codeRunner;

    private ReadingExerciseSpecification $specification;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
        config(['reading.max_generation_attempts' => 3]);
        $this->llmClient = new FakeLlmClient;
        $this->codeRunner = new FakeCodeRunner;
        $this->app->instance(LlmClient::class, $this->llmClient);
        $this->app->instance(CodeRunner::class, $this->codeRunner);
        $this->specification = ReadingExamples::specification(ReadingExerciseType::PredictOutput);
    }

    public function test_a_rejected_exercise_is_generated_again_while_attempts_are_left(): void
    {
        $this->llmClient->queueJsonResponse(ReadingExamples::generatorPayload(ReadingExerciseType::PredictOutput));
        $this->codeRunner->queueTimeout();

        $this->runJob(new GenerateReadingExerciseJob($this->specification, attempt: 1));

        $this->assertSame(ReadingExerciseStatus::Rejected, ReadingExercise::query()->sole()->status);
        Queue::assertPushed(GenerateReadingExerciseJob::class, fn (GenerateReadingExerciseJob $job): bool => $job->attempt === 2
            && $job->specification == $this->specification);
    }

    public function test_a_rejected_exercise_is_not_generated_again_after_the_last_attempt(): void
    {
        $this->llmClient->queueJsonResponse(ReadingExamples::generatorPayload(ReadingExerciseType::PredictOutput));
        $this->codeRunner->queueTimeout();

        $this->runJob(new GenerateReadingExerciseJob($this->specification, attempt: 3));

        Queue::assertNotPushed(GenerateReadingExerciseJob::class);
    }

    public function test_an_invalid_generator_answer_is_tried_again(): void
    {
        $this->llmClient->queueResponse('not json')->queueResponse('still not json');

        $this->runJob(new GenerateReadingExerciseJob($this->specification, attempt: 1));

        Queue::assertPushed(GenerateReadingExerciseJob::class, fn (GenerateReadingExerciseJob $job): bool => $job->attempt === 2);
    }

    public function test_a_ready_exercise_ends_the_generation(): void
    {
        $this->llmClient->queueJsonResponse(ReadingExamples::generatorPayload(ReadingExerciseType::PredictOutput));
        $this->codeRunner->queueResponder(fn (string $program) => ReadingExamples::tracedRunResult($program, '6'));

        $this->runJob(new GenerateReadingExerciseJob($this->specification, attempt: 1));

        $this->assertSame(ReadingExerciseStatus::Ready, ReadingExercise::query()->sole()->status);
        Queue::assertNotPushed(GenerateReadingExerciseJob::class);
    }

    public function test_it_goes_back_to_the_queue_when_a_free_tier_limit_is_reached(): void
    {
        $this->assertInstanceOf(RetryWhenLlmRateLimited::class, (new GenerateReadingExerciseJob($this->specification))->middleware()[0]);
    }

    private function runJob(GenerateReadingExerciseJob $job): void
    {
        $this->app->call([$job, 'handle']);
    }
}
