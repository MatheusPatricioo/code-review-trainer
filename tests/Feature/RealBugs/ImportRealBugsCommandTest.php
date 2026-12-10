<?php

declare(strict_types=1);

namespace Tests\Feature\RealBugs;

use App\Contracts\LlmClient;
use App\Enums\LlmTask;
use App\Models\RealBugSource;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\PendingCommand;
use Tests\Fakes\FakeLlmClient;
use Tests\TestCase;

class ImportRealBugsCommandTest extends TestCase
{
    use RefreshDatabase;

    private const string ADVISORY = 'https://github.com/advisories/GHSA-aaaa-bbbb-cccc';

    private FakeLlmClient $llmClient;

    private string $folder;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
        $this->llmClient = new FakeLlmClient;
        $this->app->instance(LlmClient::class, $this->llmClient);
        $this->folder = sys_get_temp_dir().'/real-bugs-'.uniqid();
        File::ensureDirectoryExists("{$this->folder}/pasted");
        File::put("{$this->folder}/pasted/fix.md", "The job charged twice on retry.\n- \$gateway->charge(\$order);\n+ \$gateway->charge(\$order, \$order->idempotency_key);");
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->folder);

        parent::tearDown();
    }

    public function test_a_pasted_fix_is_summarized_and_saved_without_going_to_the_internet(): void
    {
        $this->llmClassifies('async_concurrency', 'job idempotency');

        $this->import('https://github.com/some/shop/commit/abc123 | some/shop | MIT | pasted/fix.md')->assertSuccessful();

        $source = RealBugSource::query()->sole();
        $this->assertSame(['some/shop', 'MIT', 'async_concurrency', 'job idempotency', 'A retried job charges again.'], [$source->project, $source->license, $source->domain, $source->topic, $source->pattern_summary]);
        $this->assertStringContainsString('The job charged twice on retry.', $source->content);
    }

    public function test_the_llm_reads_the_fix_and_the_topics_it_must_choose_from(): void
    {
        $this->llmClassifies('async_concurrency', 'job idempotency');

        $this->import('https://github.com/some/shop/commit/abc123 | some/shop | MIT | pasted/fix.md');

        $request = $this->llmClient->receivedRequests()[0];
        $this->assertSame(LlmTask::SummarizeRealBug, $request->task);
        $this->assertStringContainsString('The job charged twice on retry.', $request->userPrompt);
        $this->assertStringContainsString('job idempotency', $request->systemPrompt);
    }

    public function test_a_security_advisory_is_read_from_the_github_api(): void
    {
        Http::fake(['api.github.com/advisories/GHSA-aaaa-bbbb-cccc' => Http::response(['summary' => 'IDOR in invoices', 'description' => 'Any user could download any invoice.', 'references' => []])]);
        $this->llmClassifies('security', 'authorization (policies, IDOR)');

        $this->import(self::ADVISORY.' | some/shop | MIT')->assertSuccessful();

        $this->assertStringContainsString('Any user could download any invoice.', RealBugSource::query()->sole()->content);
        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://api.github.com/advisories/GHSA-aaaa-bbbb-cccc');
    }

    public function test_a_pull_request_is_read_with_its_patch(): void
    {
        Http::fake([
            'api.github.com/repos/some/shop/issues/42' => Http::response(['title' => 'Fix double charge', 'body' => 'Retries charged twice.', 'pull_request' => ['patch_url' => 'https://github.com/some/shop/pull/42.patch']]),
            'github.com/some/shop/pull/42.patch' => Http::response('- charge();'."\n".'+ charge($key);'),
        ]);
        $this->llmClassifies('async_concurrency', 'job idempotency');

        $this->import('https://github.com/some/shop/pull/42 | some/shop | MIT')->assertSuccessful();

        $this->assertStringContainsString('+ charge($key);', RealBugSource::query()->sole()->content);
    }

    public function test_a_commit_link_without_a_pasted_fix_is_reported_and_skipped(): void
    {
        $this->import('https://github.com/some/shop/commit/abc123 | some/shop | MIT')->expectsOutputToContain('paste')->assertFailed();

        $this->assertDatabaseCount('real_bug_sources', 0);
    }

    public function test_a_link_already_imported_is_skipped_without_asking_the_llm(): void
    {
        $this->llmClassifies('async_concurrency', 'job idempotency');
        $this->import('https://github.com/some/shop/commit/abc123 | some/shop | MIT | pasted/fix.md');

        $this->import('https://github.com/some/shop/commit/abc123 | some/shop | MIT | pasted/fix.md')->assertSuccessful();

        $this->assertDatabaseCount('real_bug_sources', 1);
        $this->assertCount(1, $this->llmClient->receivedRequests());
    }

    public function test_a_topic_outside_the_domain_is_refused(): void
    {
        $this->llmClassifies('async_concurrency', 'SQL injection');

        $this->import('https://github.com/some/shop/commit/abc123 | some/shop | MIT | pasted/fix.md')->assertFailed();

        $this->assertDatabaseCount('real_bug_sources', 0);
    }

    public function test_a_long_fix_is_cut_before_going_to_the_llm(): void
    {
        config(['real_bugs.max_source_characters' => 20]);
        $this->llmClassifies('async_concurrency', 'job idempotency');

        $this->import('https://github.com/some/shop/commit/abc123 | some/shop | MIT | pasted/fix.md');

        $this->assertStringNotContainsString('idempotency_key', $this->llmClient->receivedRequests()[0]->userPrompt);
    }

    private function llmClassifies(string $domain, string $topic): void
    {
        $this->llmClient->queueJsonResponse(['pattern_summary' => 'A retried job charges again.', 'domain' => $domain, 'topic' => $topic]);
    }

    private function import(string $line): PendingCommand
    {
        File::put("{$this->folder}/list.txt", $line);

        return $this->artisan('real-bugs:import', ['file' => "{$this->folder}/list.txt"]);
    }
}
