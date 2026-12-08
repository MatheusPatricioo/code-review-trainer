<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Llm;

use App\Data\LlmModel;
use App\Enums\LlmTask;
use App\Exceptions\LlmRateLimitedException;
use App\Services\Llm\ProviderRateLimiter;
use Illuminate\Cache\RateLimiter;
use Tests\TestCase;

class ProviderRateLimiterTest extends TestCase
{
    private ProviderRateLimiter $rateLimiter;

    private LlmModel $gemini;

    protected function setUp(): void
    {
        parent::setUp();

        $this->rateLimiter = new ProviderRateLimiter($this->app->make(RateLimiter::class), [
            'gemini' => ['per_minute' => 2, 'per_day' => 3],
            'groq' => ['per_minute' => 2, 'per_day' => 100],
            'ollama' => ['per_minute' => null, 'per_day' => null],
        ]);
        $this->gemini = new LlmModel('gemini', 'gemini-model');
    }

    public function test_it_allows_calls_up_to_the_per_minute_limit(): void
    {
        $this->rateLimiter->acquire(LlmTask::GeneratePullRequest, $this->gemini);
        $this->rateLimiter->acquire(LlmTask::GeneratePullRequest, $this->gemini);

        $this->assertSame(2, $this->rateLimiter->callsThisMinute('gemini'));
    }

    public function test_it_refuses_a_call_beyond_the_per_minute_limit(): void
    {
        $this->rateLimiter->acquire(LlmTask::GeneratePullRequest, $this->gemini);
        $this->rateLimiter->acquire(LlmTask::GeneratePullRequest, $this->gemini);

        $this->expectException(LlmRateLimitedException::class);

        $this->rateLimiter->acquire(LlmTask::GeneratePullRequest, $this->gemini);
    }

    public function test_the_per_minute_refusal_says_to_wait_at_most_a_minute(): void
    {
        $this->rateLimiter->acquire(LlmTask::GeneratePullRequest, $this->gemini);
        $this->rateLimiter->acquire(LlmTask::GeneratePullRequest, $this->gemini);

        try {
            $this->rateLimiter->acquire(LlmTask::GeneratePullRequest, $this->gemini);
            $this->fail('The third call in the same minute should be refused.');
        } catch (LlmRateLimitedException $exception) {
            $this->assertGreaterThan(0, $exception->retryAfterSeconds);
            $this->assertLessThanOrEqual(60, $exception->retryAfterSeconds);
        }
    }

    public function test_it_refuses_a_call_beyond_the_per_day_limit(): void
    {
        $this->rateLimiter->acquire(LlmTask::GeneratePullRequest, $this->gemini);
        $this->rateLimiter->acquire(LlmTask::GeneratePullRequest, $this->gemini);
        $this->travel(2)->minutes();
        $this->rateLimiter->acquire(LlmTask::GeneratePullRequest, $this->gemini);

        try {
            $this->rateLimiter->acquire(LlmTask::GeneratePullRequest, $this->gemini);
            $this->fail('The fourth call of the day should be refused.');
        } catch (LlmRateLimitedException $exception) {
            $this->assertGreaterThan(60, $exception->retryAfterSeconds);
        }
    }

    public function test_a_refused_call_is_not_counted(): void
    {
        $this->rateLimiter->acquire(LlmTask::GeneratePullRequest, $this->gemini);
        $this->rateLimiter->acquire(LlmTask::GeneratePullRequest, $this->gemini);

        try {
            $this->rateLimiter->acquire(LlmTask::GeneratePullRequest, $this->gemini);
        } catch (LlmRateLimitedException) {
        }

        $this->assertSame(2, $this->rateLimiter->callsThisMinute('gemini'));
    }

    public function test_each_provider_has_its_own_count(): void
    {
        $this->rateLimiter->acquire(LlmTask::GeneratePullRequest, $this->gemini);
        $this->rateLimiter->acquire(LlmTask::GeneratePullRequest, $this->gemini);

        $this->rateLimiter->acquire(LlmTask::ReviewPullRequestBlind, new LlmModel('groq', 'groq-model'));

        $this->assertSame(1, $this->rateLimiter->callsThisMinute('groq'));
    }

    public function test_a_provider_without_limits_is_never_refused(): void
    {
        $local = new LlmModel('ollama', 'local-model');

        for ($call = 1; $call <= 5; $call++) {
            $this->rateLimiter->acquire(LlmTask::WriteReportText, $local);
        }

        $this->assertSame(5, $this->rateLimiter->callsThisMinute('ollama'));
    }

    public function test_the_minute_window_resets_after_a_minute(): void
    {
        $this->rateLimiter->acquire(LlmTask::GeneratePullRequest, $this->gemini);
        $this->rateLimiter->acquire(LlmTask::GeneratePullRequest, $this->gemini);

        $this->travel(61)->seconds();
        $this->rateLimiter->acquire(LlmTask::GeneratePullRequest, $this->gemini);

        $this->assertSame(1, $this->rateLimiter->callsThisMinute('gemini'));
    }
}
