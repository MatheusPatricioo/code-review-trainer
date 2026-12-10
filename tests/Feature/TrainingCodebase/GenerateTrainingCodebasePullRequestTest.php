<?php

declare(strict_types=1);

namespace Tests\Feature\TrainingCodebase;

use App\Contracts\LlmClient;
use App\Data\PullRequestTarget;
use App\Data\PullRequestTopic;
use App\Enums\Level;
use App\Enums\PullRequestScope;
use App\Enums\Track;
use App\Exceptions\InvalidGeneratedContentException;
use App\Models\PullRequest;
use App\Services\PullRequests\IssuePresenceDraw;
use App\Services\TrainingCodebase\PullRequestScopeDraw;
use App\UseCases\PullRequests\GeneratePullRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Queue;
use Tests\Fakes\FakeLlmClient;
use Tests\Support\PullRequestExamples;
use Tests\TestCase;

class GenerateTrainingCodebasePullRequestTest extends TestCase
{
    use RefreshDatabase;

    private FakeLlmClient $llmClient;

    private string $root;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
        $this->llmClient = new FakeLlmClient;
        $this->app->instance(LlmClient::class, $this->llmClient);
        $this->app->instance(IssuePresenceDraw::class, new IssuePresenceDraw(cleanRatio: 0.0, randomFraction: fn (): float => 0.5));

        $this->root = sys_get_temp_dir().'/training-codebase-generation-'.uniqid();
        $this->writeFile('ARCHITECTURE.md', '# Jobs are idempotent.');
        $this->writeFile('app/Modules/Payments/Jobs/ChargeOrderJob.php', '<?php // the charge job of the project');
        $this->writeFile(PullRequestExamples::FILE_PATH, "<?php\n\nprojectVersion();\n");
        config(['training_codebase.source_path' => $this->root, 'training_codebase.working_path' => $this->root]);
        $this->drawScope(toTheTrainingCodebase: true);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->root);

        parent::tearDown();
    }

    public function test_the_pull_request_is_saved_as_a_change_to_the_modules_of_its_domain(): void
    {
        $this->llmClient->queueJsonResponse(PullRequestExamples::generatorPayload());

        $saved = $this->generate(Level::Dev2)->fresh();

        $this->assertSame([PullRequestScope::TrainingCodebase, ['Payments', 'Inventory']], [$saved->scope, $saved->modules]);
    }

    public function test_the_generator_receives_the_conventions_and_the_files_of_the_modules(): void
    {
        $this->llmClient->queueJsonResponse(PullRequestExamples::generatorPayload());

        $this->generate(Level::Dev2);

        $prompt = $this->llmClient->receivedRequests()[0]->systemPrompt;
        $this->assertStringContainsString('# Jobs are idempotent.', $prompt);
        $this->assertStringContainsString('<?php // the charge job of the project', $prompt);
    }

    public function test_the_content_before_the_change_comes_from_the_project_not_from_the_generator(): void
    {
        $this->llmClient->queueJsonResponse(PullRequestExamples::generatorPayload());

        $saved = $this->generate(Level::Dev2)->fresh();

        $this->assertSame("<?php\n\nprojectVersion();\n", $saved->files()[0]->before);
        $this->assertStringContainsString('-projectVersion();', $saved->diff);
    }

    public function test_a_modified_file_that_the_project_does_not_have_is_refused(): void
    {
        File::delete($this->root.'/'.PullRequestExamples::FILE_PATH);
        $this->llmClient->queueJsonResponse(PullRequestExamples::generatorPayload());

        $this->expectException(InvalidGeneratedContentException::class);

        $this->generate(Level::Dev2);
    }

    public function test_a_path_that_leaves_the_project_is_refused(): void
    {
        $payload = PullRequestExamples::generatorPayload();
        $payload['files'][0]['path'] = '../../.env';
        $payload['files'][0]['status'] = 'added';
        $this->llmClient->queueJsonResponse($payload);

        $this->expectException(InvalidGeneratedContentException::class);

        $this->generate(Level::Dev2);
    }

    public function test_from_dev_2_on_a_problem_must_need_the_rest_of_the_project_to_be_seen(): void
    {
        $this->llmClient->queueJsonResponse(PullRequestExamples::generatorPayload());

        $this->generate(Level::Dev2);

        $this->assertStringContainsString('At least one problem MUST', $this->llmClient->receivedRequests()[0]->systemPrompt);
    }

    public function test_in_dev_1_a_problem_of_context_is_only_allowed(): void
    {
        $this->llmClient->queueJsonResponse(PullRequestExamples::generatorPayload());

        $this->generate(Level::Dev1);

        $this->assertStringContainsString('One of the problems MAY', $this->llmClient->receivedRequests()[0]->systemPrompt);
    }

    public function test_an_isolated_pull_request_gets_no_project_context(): void
    {
        $this->drawScope(toTheTrainingCodebase: false);
        $this->llmClient->queueJsonResponse(PullRequestExamples::generatorPayload());

        $saved = $this->generate(Level::Dev2)->fresh();

        $this->assertSame(PullRequestScope::Isolated, $saved->scope);
        $this->assertStringNotContainsString('# Jobs are idempotent.', $this->llmClient->receivedRequests()[0]->systemPrompt);
    }

    private function generate(Level $level): PullRequest
    {
        return app(GeneratePullRequest::class)->execute(new PullRequestTarget(Track::Main, $level, new PullRequestTopic('async_concurrency', 'job idempotency'), 2));
    }

    private function drawScope(bool $toTheTrainingCodebase): void
    {
        $this->app->instance(PullRequestScopeDraw::class, new PullRequestScopeDraw(
            ['dev_1' => 1.0, 'dev_2' => 1.0],
            ['async_concurrency' => ['Payments', 'Inventory']],
            fn (): float => $toTheTrainingCodebase ? 0.0 : 1.0,
        ));
    }

    private function writeFile(string $relativePath, string $content): void
    {
        File::ensureDirectoryExists(dirname("{$this->root}/{$relativePath}"));
        File::put("{$this->root}/{$relativePath}", $content);
    }
}
