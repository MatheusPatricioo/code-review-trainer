<?php

declare(strict_types=1);

namespace Tests\Feature\Git;

use App\Contracts\GitHostingClient;
use App\Data\GeneratedPullRequest;
use App\Data\PullRequestFile;
use App\Exceptions\GitHostingException;
use App\Models\PullRequest;
use App\Repositories\PullRequestRepository;
use App\Repositories\TrainingSettingsRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia;
use Tests\Fakes\FakeGitHostingClient;
use Tests\Support\PullRequestExamples;
use Tests\TestCase;

class PublishPullRequestToGitTest extends TestCase
{
    use RefreshDatabase;

    private FakeGitHostingClient $git;

    private PullRequest $pullRequest;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
        config(['git.token' => 'secret-token', 'git.provider' => 'github', 'git.repository' => 'me/training']);
        $this->git = new FakeGitHostingClient;
        $this->app->instance(GitHostingClient::class, $this->git);
        $this->turnGitMode(on: true);
        $this->pullRequest = $this->readyPullRequest(PullRequestExamples::generated());
    }

    public function test_publishing_opens_the_pull_request_and_remembers_where(): void
    {
        $this->post("/pull-requests/{$this->pullRequest->id}/git")->assertRedirect("/pull-requests/{$this->pullRequest->id}");

        $this->pullRequest->refresh();
        $this->assertSame(['github', 1, 'https://github.com/me/training/pull/1'], [$this->pullRequest->git_provider, $this->pullRequest->git_number, $this->pullRequest->git_url]);
        $this->assertNotNull($this->pullRequest->git_published_at);
    }

    public function test_the_two_versions_of_the_code_are_sent(): void
    {
        $this->post("/pull-requests/{$this->pullRequest->id}/git");

        $publication = $this->git->publications[0];
        $this->assertSame([PullRequestExamples::FILE_PATH => "<?php\n\nold();\n"], $publication->baseFiles);
        $this->assertSame([PullRequestExamples::FILE_PATH => PullRequestExamples::code()], $publication->headFiles);
        $this->assertSame([$this->pullRequest->title, $this->pullRequest->description], [$publication->title, $publication->description]);
    }

    public function test_an_added_file_does_not_exist_before_and_a_deleted_one_does_not_exist_after(): void
    {
        $pullRequest = $this->readyPullRequest(PullRequestExamples::generated(files: [
            new PullRequestFile('app/New.php', 'added', '', "<?php // new\n"),
            new PullRequestFile('app/Old.php', 'deleted', "<?php // old\n", ''),
        ]));

        $this->post("/pull-requests/{$pullRequest->id}/git");

        $publication = $this->git->publications[0];
        $this->assertSame(['app/New.php' => null, 'app/Old.php' => "<?php // old\n"], $publication->baseFiles);
        $this->assertSame(['app/New.php' => "<?php // new\n", 'app/Old.php' => null], $publication->headFiles);
    }

    public function test_nothing_of_the_answer_key_is_sent(): void
    {
        $this->post("/pull-requests/{$this->pullRequest->id}/git");

        $sent = $this->git->everythingSent();
        $this->assertStringNotContainsString('Charge is not idempotent', $sent);
        $this->assertStringNotContainsString('A retry charges again.', $sent);
        $this->assertStringNotContainsString('Customers charged twice.', $sent);
        $this->assertStringNotContainsString('Jobs can run more than once.', $sent);
    }

    public function test_publishing_twice_keeps_the_first_pull_request(): void
    {
        $this->post("/pull-requests/{$this->pullRequest->id}/git");
        $this->post("/pull-requests/{$this->pullRequest->id}/git");

        $this->assertCount(1, $this->git->publications);
    }

    public function test_with_the_git_mode_off_nothing_is_published(): void
    {
        $this->turnGitMode(on: false);

        $this->post("/pull-requests/{$this->pullRequest->id}/git")->assertNotFound();

        $this->assertSame([], $this->git->publications);
    }

    public function test_a_provider_error_is_shown_without_breaking_the_page(): void
    {
        $this->git->failWith(new GitHostingException('GitHub answered 401'));

        $this->post("/pull-requests/{$this->pullRequest->id}/git")->assertSessionHasErrors('git');

        $this->assertNull($this->pullRequest->refresh()->git_number);
    }

    public function test_the_page_offers_to_open_it_on_git_when_the_mode_is_on(): void
    {
        $this->get("/pull-requests/{$this->pullRequest->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('git.provider', 'github')
            ->where('git.url', null)
            ->where('git.publishUrl', route('pull-requests.git.publish', $this->pullRequest)));
    }

    public function test_the_page_has_no_git_box_when_the_mode_is_off(): void
    {
        $this->turnGitMode(on: false);

        $this->get("/pull-requests/{$this->pullRequest->id}")->assertInertia(fn (AssertableInertia $page) => $page->where('git', null));
    }

    private function readyPullRequest(GeneratedPullRequest $generated): PullRequest
    {
        $repository = new PullRequestRepository;
        $pullRequest = $repository->create($generated, diff: '');
        $repository->markReady($pullRequest, 'groq/groq-model');

        return $pullRequest;
    }

    private function turnGitMode(bool $on): void
    {
        $settings = new TrainingSettingsRepository;
        $settings->updateGitMode($settings->current(), $on, 'github', 'me/training');
    }
}
