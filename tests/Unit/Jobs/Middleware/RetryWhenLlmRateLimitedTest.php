<?php

declare(strict_types=1);

namespace Tests\Unit\Jobs\Middleware;

use App\Data\LlmModel;
use App\Enums\LlmTask;
use App\Exceptions\LlmRateLimitedException;
use App\Jobs\Middleware\RetryWhenLlmRateLimited;
use App\Services\Llm\LlmCallContext;
use Tests\Fakes\FakeQueuedJob;
use Tests\TestCase;

class RetryWhenLlmRateLimitedTest extends TestCase
{
    private LlmCallContext $callContext;

    private RetryWhenLlmRateLimited $middleware;

    private FakeQueuedJob $job;

    protected function setUp(): void
    {
        parent::setUp();

        $this->callContext = new LlmCallContext;
        $this->middleware = new RetryWhenLlmRateLimited($this->callContext);
        $this->job = new FakeQueuedJob;
    }

    public function test_a_rate_limited_job_goes_back_to_the_queue_with_the_wait(): void
    {
        $this->middleware->handle($this->job, fn () => throw $this->rateLimited(retryAfterSeconds: 42));

        $this->assertSame(42, $this->job->releasedWithDelay);
    }

    public function test_a_job_that_finishes_is_not_released(): void
    {
        $this->middleware->handle($this->job, fn (): null => null);

        $this->assertNull($this->job->releasedWithDelay);
    }

    public function test_the_job_runs_marked_as_inside_the_queue(): void
    {
        $insideQueueWhileRunning = null;

        $this->middleware->handle($this->job, function () use (&$insideQueueWhileRunning): void {
            $insideQueueWhileRunning = $this->callContext->isInsideQueue();
        });

        $this->assertTrue($insideQueueWhileRunning);
    }

    public function test_the_queue_mark_is_removed_after_the_job(): void
    {
        $this->middleware->handle($this->job, fn () => throw $this->rateLimited(retryAfterSeconds: 42));

        $this->assertFalse($this->callContext->isInsideQueue());
    }

    private function rateLimited(int $retryAfterSeconds): LlmRateLimitedException
    {
        return LlmRateLimitedException::limitReached(
            LlmTask::GeneratePullRequest,
            new LlmModel('gemini', 'gemini-model'),
            $retryAfterSeconds,
            'Free tier limit reached.',
        );
    }
}
