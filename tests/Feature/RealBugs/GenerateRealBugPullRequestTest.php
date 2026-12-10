<?php

declare(strict_types=1);

namespace Tests\Feature\RealBugs;

use App\Contracts\LlmClient;
use App\Data\PullRequestTarget;
use App\Data\PullRequestTopic;
use App\Enums\Level;
use App\Enums\PullRequestOrigin;
use App\Enums\PullRequestScope;
use App\Enums\Track;
use App\Models\PullRequest;
use App\Models\RealBugSource;
use App\Services\PullRequests\IssuePresenceDraw;
use App\Services\RealBugs\RealBugDraw;
use App\UseCases\PullRequests\GeneratePullRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Queue;
use Tests\Fakes\FakeLlmClient;
use Tests\Support\PullRequestExamples;
use Tests\TestCase;

class GenerateRealBugPullRequestTest extends TestCase
{
    use RefreshDatabase;

    private FakeLlmClient $llmClient;

    private RealBugSource $source;

    private string $root;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
        $this->llmClient = new FakeLlmClient;
        $this->app->instance(LlmClient::class, $this->llmClient);
        $this->llmClient->queueJsonResponse(PullRequestExamples::generatorPayload());
        $this->drawRealBug(true);
        $this->app->instance(IssuePresenceDraw::class, new IssuePresenceDraw(cleanRatio: 1.0, randomFraction: fn (): float => 0.5));

        $this->root = sys_get_temp_dir().'/real-bug-generation-'.uniqid();
        File::ensureDirectoryExists("{$this->root}/app/Jobs");
        File::put("{$this->root}/ARCHITECTURE.md", '# Jobs are idempotent.');
        File::put("{$this->root}/".PullRequestExamples::FILE_PATH, "<?php\n\nold();\n");
        config(['training_codebase.source_path' => $this->root, 'training_codebase.working_path' => $this->root]);

        $this->source = RealBugSource::query()->create([
            'url' => 'https://github.com/advisories/GHSA-aaaa-bbbb-cccc', 'project' => 'some/shop', 'license' => 'MIT',
            'content' => 'The fix.', 'pattern_summary' => 'A retried job charged the customer again.',
            'domain' => 'async_concurrency', 'topic' => 'job idempotency',
        ]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->root);

        parent::tearDown();
    }

    public function test_a_drawn_real_bug_of_the_topic_becomes_the_origin_of_the_pull_request(): void
    {
        $saved = $this->generate()->fresh();

        $this->assertSame([PullRequestOrigin::RealBug, $this->source->id], [$saved->origin, $saved->real_bug_source_id]);
        $this->assertSame(1, $this->source->fresh()->times_used);
    }

    public function test_the_generator_recreates_the_pattern_without_copying_the_original(): void
    {
        $this->generate();

        $prompt = $this->llmClient->receivedRequests()[0]->systemPrompt;
        $this->assertStringContainsString('A retried job charged the customer again.', $prompt);
        $this->assertStringContainsString('Do NOT copy', $prompt);
    }

    public function test_a_real_bug_pull_request_always_has_the_bug(): void
    {
        $this->assertTrue($this->generate()->fresh()->has_issues);
    }

    public function test_a_real_bug_is_recreated_in_the_training_codebase(): void
    {
        $this->assertSame(PullRequestScope::TrainingCodebase, $this->generate()->fresh()->scope);
    }

    public function test_a_draw_at_or_above_the_share_writes_a_generated_pull_request(): void
    {
        $this->drawRealBug(false);
        $this->drawIssues();

        $this->assertSame(PullRequestOrigin::Generated, $this->generate()->fresh()->origin);
    }

    public function test_without_a_real_bug_of_the_topic_the_pull_request_is_generated(): void
    {
        $this->source->update(['topic' => 'race conditions']);
        $this->drawIssues();

        $this->assertSame(PullRequestOrigin::Generated, $this->generate()->fresh()->origin);
    }

    private function generate(): PullRequest
    {
        return app(GeneratePullRequest::class)->execute(new PullRequestTarget(Track::Main, Level::Dev2, new PullRequestTopic('async_concurrency', 'job idempotency'), 2));
    }

    private function drawIssues(): void
    {
        $this->app->instance(IssuePresenceDraw::class, new IssuePresenceDraw(cleanRatio: 0.0, randomFraction: fn (): float => 0.5));
    }

    private function drawRealBug(bool $picked): void
    {
        $this->app->instance(RealBugDraw::class, new RealBugDraw(share: 0.2, randomFraction: fn (): float => $picked ? 0.1 : 0.2));
    }
}
