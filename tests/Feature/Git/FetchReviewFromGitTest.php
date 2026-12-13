<?php

declare(strict_types=1);

namespace Tests\Feature\Git;

use App\Contracts\GitHostingClient;
use App\Data\FetchedGitReview;
use App\Data\FetchedGitReviewComment;
use App\Enums\Confidence;
use App\Enums\ReviewAction;
use App\Enums\ReviewStatus;
use App\Enums\Severity;
use App\Exceptions\GitHostingException;
use App\Models\PullRequest;
use App\Models\Review;
use App\Models\ReviewComment;
use App\Repositories\PullRequestRepository;
use App\Repositories\TrainingSettingsRepository;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpFoundation\Response;
use Tests\Fakes\FakeGitHostingClient;
use Tests\Support\PullRequestExamples;
use Tests\TestCase;

class FetchReviewFromGitTest extends TestCase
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
        $this->pullRequest = $this->publishedPullRequest(7);
    }

    public function test_the_review_becomes_a_review_of_the_app_and_follows_the_usual_flow(): void
    {
        $this->git->reviewOf(7, $this->fetchedReview());

        $response = $this->fetch();

        $review = Review::query()->sole();
        $response->assertRedirect("/reviews/{$review->id}");
        $this->assertSame([ReviewAction::RequestChanges, 'The job is not idempotent.', ReviewStatus::AwaitingConceptAnswer], [$review->action, $review->general_comment, $review->status]);
        $this->assertSame('The author adds an idempotency key.', $review->consequence);
    }

    public function test_the_explanation_and_the_confidence_come_from_the_app(): void
    {
        $this->git->reviewOf(7, $this->fetchedReview());

        $this->fetch();

        $review = Review::query()->sole();
        $this->assertSame(['Charges the order, but a retry charges twice.', Confidence::Sure], [$review->self_explanation, $review->confidence]);
    }

    public function test_the_time_counts_from_the_opening_of_the_pull_request(): void
    {
        $this->git->reviewOf(7, $this->fetchedReview());

        $this->fetch();

        $this->assertSame(1200, Review::query()->sole()->time_spent_seconds);
    }

    public function test_the_time_stops_at_one_day(): void
    {
        $this->git->reviewOf(7, $this->fetchedReview(submittedAt: '2026-12-20T14:00:00Z'));

        $this->fetch();

        $this->assertSame(86400, Review::query()->sole()->time_spent_seconds);
    }

    public function test_a_line_comment_keeps_its_file_and_lines(): void
    {
        $comment = $this->fetchedComment('A retry charges again.');

        $this->assertSame([PullRequestExamples::FILE_PATH, 5, 7, 'A retry charges again.'], [$comment->file, $comment->line_start, $comment->line_end, $comment->body]);
    }

    #[DataProvider('severityPrefixes')]
    public function test_the_severity_is_the_prefix_of_the_comment(string $written, Severity $severity, string $body): void
    {
        $comment = $this->fetchedComment($written);

        $this->assertSame([$severity, $body], [$comment->severity, $comment->body]);
    }

    /**
     * @return array<string, array{string, Severity, string}>
     */
    public static function severityPrefixes(): array
    {
        return [
            'plain' => ['blocker: a retry charges again', Severity::Blocker, 'a retry charges again'],
            'bold' => ['**Nit:** rename it', Severity::Nit, 'rename it'],
            'brackets' => ['[minor] rename it', Severity::Minor, 'rename it'],
            'brackets and colon' => ['[minor]: rename it', Severity::Minor, 'rename it'],
            'none' => ['rename it', Severity::Major, 'rename it'],
            'a word that is not a prefix' => ['Minor detail here', Severity::Major, 'Minor detail here'],
        ];
    }

    public function test_a_suggestion_block_is_the_suggested_fix(): void
    {
        $comment = $this->fetchedComment("Not idempotent.\n```suggestion\n\$gateway->chargeOnce(\$this->order);\n```");

        $this->assertSame(['Not idempotent.', '$gateway->chargeOnce($this->order);'], [$comment->body, $comment->suggested_fix]);
    }

    public function test_a_comment_on_a_file_outside_the_pull_request_is_ignored(): void
    {
        $this->git->reviewOf(7, $this->fetchedReview([new FetchedGitReviewComment('README.md', 1, 1, 'Unrelated.')]));

        $this->fetch();

        $this->assertSame(0, Review::query()->sole()->comments()->count());
    }

    public function test_without_a_review_there_yet_nothing_is_saved_and_the_page_says_so(): void
    {
        $this->fetch()->assertSessionHasErrors('git');

        $this->assertSame(0, Review::query()->count());
    }

    public function test_a_provider_error_is_shown_and_nothing_is_saved(): void
    {
        $this->git->failWith(new GitHostingException('GitHub answered 500'));

        $this->fetch()->assertSessionHasErrors('git');

        $this->assertSame(0, Review::query()->count());
    }

    public function test_a_pull_request_of_another_repository_is_not_read(): void
    {
        // The number 7 of the repository of the settings is another pull request.
        $this->pullRequest->update(['git_url' => 'https://github.com/me/old-training/pull/7']);
        $this->git->reviewOf(7, $this->fetchedReview());

        $this->fetch()->assertSessionHasErrors('git');

        $this->assertSame(0, Review::query()->count());
    }

    public function test_the_explanation_and_the_confidence_are_required(): void
    {
        $this->git->reviewOf(7, $this->fetchedReview());

        $this->post("/pull-requests/{$this->pullRequest->id}/git/review")->assertSessionHasErrors(['git_self_explanation', 'git_confidence']);

        $this->assertSame(0, Review::query()->count());
    }

    public function test_with_the_git_mode_off_nothing_is_fetched(): void
    {
        $this->turnGitMode(on: false);

        $this->fetch()->assertNotFound();
    }

    public function test_a_pull_request_that_was_not_opened_there_has_no_review_to_fetch(): void
    {
        $this->pullRequest->update(['git_number' => null]);

        $this->fetch()->assertNotFound();
    }

    public function test_the_page_tells_where_to_fetch_the_review(): void
    {
        $this->get("/pull-requests/{$this->pullRequest->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('git.fetchReviewUrl', route('pull-requests.git.review', $this->pullRequest)));
    }

    public function test_the_command_fetches_every_review_already_submitted(): void
    {
        $this->publishedPullRequest(8);
        $this->git->reviewOf(7, $this->fetchedReview());

        $this->artisan('git:fetch-reviews')
            ->expectsOutputToContain("PR {$this->pullRequest->id}: review")
            ->expectsOutputToContain('not reviewed yet')
            ->assertSuccessful();

        $this->assertSame($this->pullRequest->id, Review::query()->sole()->pull_request_id);
    }

    public function test_the_command_leaves_reviewed_pull_requests_alone(): void
    {
        $this->git->reviewOf(7, $this->fetchedReview());
        $this->fetch();

        $this->artisan('git:fetch-reviews')->expectsOutputToContain('No open pull request')->assertSuccessful();
    }

    public function test_the_command_fails_when_the_provider_does_not_answer(): void
    {
        $this->git->failWith(new GitHostingException('GitHub answered 500'));

        $this->artisan('git:fetch-reviews')->expectsOutputToContain('GitHub answered 500')->assertFailed();
    }

    public function test_the_command_does_nothing_with_the_git_mode_off(): void
    {
        $this->turnGitMode(on: false);
        $this->git->reviewOf(7, $this->fetchedReview());

        $this->artisan('git:fetch-reviews')->expectsOutputToContain('Git mode is off')->assertFailed();

        $this->assertSame(0, Review::query()->count());
    }

    /**
     * @return TestResponse<Response>
     */
    private function fetch(): TestResponse
    {
        return $this->post("/pull-requests/{$this->pullRequest->id}/git/review", ['git_self_explanation' => 'Charges the order, but a retry charges twice.', 'git_confidence' => 'sure']);
    }

    private function fetchedComment(string $body): ReviewComment
    {
        $this->git->reviewOf(7, $this->fetchedReview([new FetchedGitReviewComment(PullRequestExamples::FILE_PATH, 5, 7, $body)]));
        $this->fetch();

        return Review::query()->sole()->comments()->sole();
    }

    /**
     * @param  list<FetchedGitReviewComment>  $comments
     */
    private function fetchedReview(array $comments = [], string $submittedAt = '2026-12-10T14:20:00Z'): FetchedGitReview
    {
        return new FetchedGitReview(ReviewAction::RequestChanges, 'The job is not idempotent.', $comments, CarbonImmutable::parse($submittedAt));
    }

    private function publishedPullRequest(int $number): PullRequest
    {
        $repository = new PullRequestRepository;
        $pullRequest = $repository->create(PullRequestExamples::generated(), diff: '');
        $repository->markReady($pullRequest, 'groq/groq-model');
        $pullRequest->update(['git_provider' => 'github', 'git_number' => $number, 'git_url' => "https://github.com/me/training/pull/{$number}", 'git_published_at' => '2026-12-10 14:00:00']);

        return $pullRequest;
    }

    private function turnGitMode(bool $on): void
    {
        $settings = new TrainingSettingsRepository;
        $settings->updateGitMode($settings->current(), $on, 'github', 'me/training');
    }
}
