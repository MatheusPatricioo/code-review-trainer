<?php

declare(strict_types=1);

namespace Tests\Feature\TrainingCodebase;

use App\Contracts\LlmClient;
use App\Enums\PullRequestScope;
use App\Repositories\PullRequestRepository;
use App\UseCases\PullRequests\ValidateAnswerKey;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\Fakes\FakeLlmClient;
use Tests\Support\PullRequestExamples;
use Tests\TestCase;

class ValidateTrainingCodebasePullRequestTest extends TestCase
{
    use RefreshDatabase;

    private FakeLlmClient $llmClient;

    private string $root;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'llm.tasks.generate_pull_request' => ['provider' => 'gemini', 'model' => 'gemini-model'],
            'llm.tasks.review_pull_request_blind' => ['provider' => 'groq', 'model' => 'groq-model'],
        ]);
        $this->llmClient = new FakeLlmClient;
        $this->app->instance(LlmClient::class, $this->llmClient);
        $this->llmClient->queueJsonResponse(['findings' => []]);

        $this->root = sys_get_temp_dir().'/training-codebase-validation-'.uniqid();
        File::ensureDirectoryExists("{$this->root}/app/Modules/Payments");
        File::put("{$this->root}/ARCHITECTURE.md", '# Jobs are idempotent.');
        File::put("{$this->root}/app/Modules/Payments/ChargeOrder.php", '<?php // the charge of the project');
        config(['training_codebase.source_path' => $this->root, 'training_codebase.working_path' => $this->root]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->root);

        parent::tearDown();
    }

    public function test_the_validator_of_a_training_codebase_pull_request_gets_the_same_project_context(): void
    {
        $pullRequest = (new PullRequestRepository)->create(PullRequestExamples::generated(scope: PullRequestScope::TrainingCodebase, modules: ['Payments']), diff: '');

        app(ValidateAnswerKey::class)->execute($pullRequest);

        $request = $this->llmClient->receivedRequests()[0];
        $this->assertStringContainsString('# Jobs are idempotent.', $request->userPrompt);
        $this->assertStringContainsString('<?php // the charge of the project', $request->userPrompt);
    }

    public function test_the_validator_of_an_isolated_pull_request_gets_no_project_context(): void
    {
        $pullRequest = (new PullRequestRepository)->create(PullRequestExamples::generated(), diff: '');

        app(ValidateAnswerKey::class)->execute($pullRequest);

        $this->assertStringNotContainsString('# Jobs are idempotent.', $this->llmClient->receivedRequests()[0]->userPrompt);
    }
}
