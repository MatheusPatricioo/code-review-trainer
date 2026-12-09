<?php

declare(strict_types=1);

namespace Tests\Feature\Commands;

use App\Contracts\LlmClient;
use App\Enums\Level;
use App\Enums\Track;
use App\Jobs\ValidateAnswerKeyJob;
use App\Models\PullRequest;
use App\Repositories\TrainingSettingsRepository;
use App\Services\PullRequests\IssuePresenceDraw;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\Fakes\FakeLlmClient;
use Tests\Support\PullRequestExamples;
use Tests\TestCase;

class GeneratePullRequestsCommandTest extends TestCase
{
    use RefreshDatabase;

    private FakeLlmClient $llmClient;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
        $this->llmClient = new FakeLlmClient;
        $this->app->instance(LlmClient::class, $this->llmClient);
        $this->app->instance(IssuePresenceDraw::class, new IssuePresenceDraw(cleanRatio: 0.0));
    }

    public function test_it_generates_the_requested_number_of_pull_requests_with_the_options(): void
    {
        $this->llmClient->queueJsonResponse(PullRequestExamples::generatorPayload())->queueJsonResponse(PullRequestExamples::generatorPayload());

        $this->artisan('pull-requests:generate', ['--level' => 'dev_2', '--domain' => 'database', '--topic' => 'indexes', '--difficulty' => 3, '--count' => 2])
            ->expectsOutputToContain('2 generated')
            ->assertSuccessful();

        $this->assertSame(2, PullRequest::query()->where('level', Level::Dev2)->where('domain', 'database')->where('topic', 'indexes')->where('difficulty', 3)->count());
    }

    public function test_batch_pull_requests_are_validated_in_the_queue_without_being_generated_again(): void
    {
        $this->llmClient->queueJsonResponse(PullRequestExamples::generatorPayload());

        $this->artisan('pull-requests:generate', ['--domain' => 'database', '--topic' => 'indexes'])->assertSuccessful();

        Queue::assertPushed(ValidateAnswerKeyJob::class, fn (ValidateAnswerKeyJob $job): bool => ! $job->regenerateOnRejection);
    }

    public function test_without_a_topic_it_picks_one_inside_the_requested_domain(): void
    {
        $this->llmClient->queueJsonResponse(PullRequestExamples::generatorPayload());

        $this->artisan('pull-requests:generate', ['--domain' => 'security'])->assertSuccessful();

        $this->assertSame('security', PullRequest::query()->sole()->domain);
    }

    public function test_it_uses_the_current_level_of_the_settings_when_none_is_given(): void
    {
        $settings = (new TrainingSettingsRepository)->current();
        $settings->update(['levels' => ['main' => 'dev_2']]);
        $this->llmClient->queueJsonResponse(PullRequestExamples::generatorPayload());

        $this->artisan('pull-requests:generate', ['--domain' => 'database', '--topic' => 'indexes'])->assertSuccessful();

        $this->assertSame(Level::Dev2, PullRequest::query()->sole()->level);
    }

    public function test_a_failed_generation_is_reported_and_the_others_go_on(): void
    {
        $this->llmClient->queueResponse('not json')->queueResponse('still not json')->queueJsonResponse(PullRequestExamples::generatorPayload());

        $this->artisan('pull-requests:generate', ['--domain' => 'database', '--topic' => 'indexes', '--count' => 2])
            ->expectsOutputToContain('1 generated, 1 failed')
            ->assertSuccessful();

        $this->assertSame(1, PullRequest::query()->count());
    }

    public function test_it_refuses_an_unknown_level(): void
    {
        $this->artisan('pull-requests:generate', ['--level' => 'dev_9'])
            ->expectsOutputToContain('dev_9')
            ->assertFailed();
    }

    public function test_it_refuses_the_reading_level_which_has_no_pull_requests(): void
    {
        $this->artisan('pull-requests:generate', ['--level' => 'reading'])
            ->expectsOutputToContain('reading')
            ->assertFailed();
    }

    public function test_it_refuses_a_difficulty_outside_one_to_five(): void
    {
        $this->artisan('pull-requests:generate', ['--difficulty' => 7])
            ->expectsOutputToContain('1 to 5')
            ->assertFailed();
    }

    public function test_it_refuses_an_unknown_domain(): void
    {
        $this->artisan('pull-requests:generate', ['--domain' => 'cooking'])
            ->expectsOutputToContain('cooking')
            ->assertFailed();
    }

    public function test_it_refuses_a_topic_without_its_domain(): void
    {
        $this->artisan('pull-requests:generate', ['--topic' => 'indexes'])
            ->expectsOutputToContain('--domain')
            ->assertFailed();
    }

    public function test_it_generates_ai_track_pull_requests_at_the_ai_level_of_the_settings(): void
    {
        $this->llmClient->queueJsonResponse(PullRequestExamples::generatorPayload());

        $this->artisan('pull-requests:generate', ['--track' => 'ai', '--domain' => 'tool_calling'])->assertSuccessful();

        $this->assertSame([Track::Ai, Level::AiFundamentals, 'tool_calling'], [PullRequest::query()->sole()->track, PullRequest::query()->sole()->level, PullRequest::query()->sole()->domain]);
    }

    public function test_without_a_track_it_uses_the_active_track(): void
    {
        $settings = new TrainingSettingsRepository;
        $settings->switchTrack($settings->current(), Track::Ai);
        $this->llmClient->queueJsonResponse(PullRequestExamples::generatorPayload());

        $this->artisan('pull-requests:generate', ['--domain' => 'rag'])->assertSuccessful();

        $this->assertSame(Track::Ai, PullRequest::query()->sole()->track);
    }

    public function test_a_level_of_another_track_is_refused(): void
    {
        $this->artisan('pull-requests:generate', ['--track' => 'ai', '--level' => 'dev_2'])
            ->expectsOutputToContain('is not a level of the ai track')
            ->assertFailed();
    }
}
