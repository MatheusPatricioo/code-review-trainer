<?php

declare(strict_types=1);

namespace Tests\Feature\TrainingCodebase;

use App\Data\AnswerKey;
use App\Enums\PullRequestScope;
use App\Enums\ReviewAction;
use App\Enums\ReviewStatus;
use App\Events\ReviewEvaluated;
use App\Models\CodebaseChange;
use App\Models\PullRequest;
use App\Models\Review;
use App\Repositories\PullRequestRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Queue;
use Tests\Support\PullRequestExamples;
use Tests\TestCase;

class TrainingCodebaseGrowsTest extends TestCase
{
    use RefreshDatabase;

    private const string ORIGINAL = "<?php\n\nold();\n";

    private string $root;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
        $this->root = sys_get_temp_dir().'/training-codebase-grows-'.uniqid();
        File::ensureDirectoryExists("{$this->root}/source/app/Jobs");
        File::put("{$this->root}/source/".PullRequestExamples::FILE_PATH, self::ORIGINAL);
        config(['training_codebase.source_path' => "{$this->root}/source", 'training_codebase.working_path' => "{$this->root}/working"]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->root);

        parent::tearDown();
    }

    public function test_a_correct_pull_request_approved_in_the_review_is_applied_to_the_project(): void
    {
        $pullRequest = $this->trainingCodebasePullRequest(PullRequestExamples::cleanAnswerKey());

        $this->review($pullRequest, ReviewAction::ApproveAndMerge);

        $this->assertSame(PullRequestExamples::code(), $this->workingFile(PullRequestExamples::FILE_PATH));
        $this->assertSame([PullRequestExamples::FILE_PATH], CodebaseChange::query()->sole()->files);
    }

    public function test_a_pull_request_with_problems_is_never_applied(): void
    {
        $pullRequest = $this->trainingCodebasePullRequest(PullRequestExamples::answerKeyWithOneIssue());

        $this->review($pullRequest, ReviewAction::ApproveAndMerge);

        $this->assertSame(self::ORIGINAL, $this->workingFile(PullRequestExamples::FILE_PATH));
        $this->assertDatabaseCount('codebase_changes', 0);
    }

    public function test_a_correct_pull_request_that_was_not_approved_is_not_applied(): void
    {
        $pullRequest = $this->trainingCodebasePullRequest(PullRequestExamples::cleanAnswerKey());

        $this->review($pullRequest, ReviewAction::RequestChanges);

        $this->assertDatabaseCount('codebase_changes', 0);
    }

    public function test_an_isolated_pull_request_does_not_touch_the_project(): void
    {
        $pullRequest = (new PullRequestRepository)->create(PullRequestExamples::generated(PullRequestExamples::cleanAnswerKey()), diff: '');

        $this->review($pullRequest, ReviewAction::ApproveAndMerge);

        $this->assertDatabaseCount('codebase_changes', 0);
    }

    public function test_a_pull_request_evaluated_again_is_applied_once(): void
    {
        $pullRequest = $this->trainingCodebasePullRequest(PullRequestExamples::cleanAnswerKey());
        $review = $this->review($pullRequest, ReviewAction::ApproveAndMerge);

        ReviewEvaluated::dispatch($review);

        $this->assertDatabaseCount('codebase_changes', 1);
    }

    public function test_a_pull_request_written_against_an_older_version_of_a_file_is_not_applied(): void
    {
        $pullRequest = $this->trainingCodebasePullRequest(PullRequestExamples::cleanAnswerKey());
        File::put("{$this->root}/working/".PullRequestExamples::FILE_PATH, "<?php\n\nchangedByAnotherPullRequest();\n");

        $this->review($pullRequest, ReviewAction::ApproveAndMerge);

        $this->assertSame("<?php\n\nchangedByAnotherPullRequest();\n", $this->workingFile(PullRequestExamples::FILE_PATH));
        $this->assertDatabaseCount('codebase_changes', 0);
    }

    private function trainingCodebasePullRequest(AnswerKey $answerKey): PullRequest
    {
        // Generating starts the working copy from the original, as GeneratePullRequest does.
        File::copyDirectory("{$this->root}/source", "{$this->root}/working");

        return (new PullRequestRepository)->create(
            PullRequestExamples::generated($answerKey, scope: PullRequestScope::TrainingCodebase, modules: ['Payments']),
            diff: '',
        );
    }

    private function review(PullRequest $pullRequest, ReviewAction $action): Review
    {
        $review = Review::query()->create([
            'pull_request_id' => $pullRequest->id,
            'action' => $action,
            'consequence' => 'Merged, pipeline green.',
            'time_spent_seconds' => 120,
            'reference_time_seconds' => 200,
            'speed_ratio' => 0.6,
            'status' => ReviewStatus::Evaluated,
            'final_score' => 9.0,
            'passed' => true,
        ]);
        ReviewEvaluated::dispatch($review);

        return $review;
    }

    private function workingFile(string $relativePath): string
    {
        return File::get("{$this->root}/working/{$relativePath}");
    }
}
