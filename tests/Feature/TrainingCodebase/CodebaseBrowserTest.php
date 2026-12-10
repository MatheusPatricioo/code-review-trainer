<?php

declare(strict_types=1);

namespace Tests\Feature\TrainingCodebase;

use App\Enums\PullRequestScope;
use App\Models\PullRequest;
use App\Repositories\PullRequestRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Inertia\Testing\AssertableInertia;
use Tests\Support\PullRequestExamples;
use Tests\TestCase;

class CodebaseBrowserTest extends TestCase
{
    use RefreshDatabase;

    private string $root;

    protected function setUp(): void
    {
        parent::setUp();

        $this->root = sys_get_temp_dir().'/training-codebase-browser-'.uniqid();
        File::ensureDirectoryExists("{$this->root}/app/Modules/Orders");
        File::put("{$this->root}/ARCHITECTURE.md", '# Conventions');
        File::put("{$this->root}/app/Modules/Orders/PlaceOrder.php", '<?php // place order');
        config(['training_codebase.source_path' => $this->root, 'training_codebase.working_path' => $this->root]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->root);

        parent::tearDown();
    }

    public function test_the_review_of_a_training_codebase_pull_request_lists_every_file_of_the_project(): void
    {
        $pullRequest = $this->readyPullRequest(PullRequestScope::TrainingCodebase);

        $this->get(route('pull-requests.show', $pullRequest))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('pullRequest.codebase', [
                'modules' => ['Orders'],
                'paths' => ['ARCHITECTURE.md', 'app/Modules/Orders/PlaceOrder.php'],
                'fileUrl' => route('training-codebase.file'),
            ]));
    }

    public function test_the_review_of_an_isolated_pull_request_has_no_project(): void
    {
        $pullRequest = $this->readyPullRequest(PullRequestScope::Isolated);

        $this->get(route('pull-requests.show', $pullRequest))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('pullRequest.codebase', null));
    }

    public function test_any_file_of_the_project_can_be_opened(): void
    {
        $this->getJson(route('training-codebase.file', ['path' => 'app/Modules/Orders/PlaceOrder.php']))
            ->assertOk()
            ->assertExactJson(['path' => 'app/Modules/Orders/PlaceOrder.php', 'content' => '<?php // place order']);
    }

    public function test_a_file_the_project_does_not_have_is_not_found(): void
    {
        $this->getJson(route('training-codebase.file', ['path' => 'app/Missing.php']))->assertNotFound();
    }

    public function test_a_path_outside_the_project_is_refused(): void
    {
        $this->getJson(route('training-codebase.file', ['path' => '../../.env']))->assertNotFound();
    }

    private function readyPullRequest(PullRequestScope $scope): PullRequest
    {
        $repository = new PullRequestRepository;
        $modules = $scope === PullRequestScope::TrainingCodebase ? ['Orders'] : [];
        $pullRequest = $repository->create(PullRequestExamples::generated(scope: $scope, modules: $modules), diff: '');
        $repository->markReady($pullRequest, 'groq/groq-model');

        return $pullRequest;
    }
}
