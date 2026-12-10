<?php

declare(strict_types=1);

namespace Tests\Feature\Git;

use App\Data\GitPullRequestPublication;
use App\Enums\ReviewAction;
use App\Exceptions\GitHostingException;
use App\Infrastructure\Git\GitHubClient;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * The answers follow the examples of the GitHub REST API documentation (docs.github.com/en/rest).
 */
class GitHubClientTest extends TestCase
{
    private const string API = 'https://api.github.com/repos/me/training';

    private GitHubClient $client;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
        config(['git.github_api_url' => 'https://api.github.com', 'git.token' => 'secret-token']);
        $this->client = new GitHubClient('me/training');
    }

    public function test_publishing_opens_the_pull_request_from_a_new_branch_into_the_default_one(): void
    {
        $this->fakeRepository();

        $published = $this->client->publishPullRequest($this->publication());

        $this->assertSame([7, 'https://github.com/me/training/pull/7'], [$published->number, $published->url]);
        Http::assertSent(fn (Request $request): bool => $request->method() === 'POST' && $request->url() === self::API.'/pulls'
            && $request['title'] === 'Charge orders in a job' && $request['head'] === 'pr/42-charge-orders' && $request['base'] === 'main');
    }

    public function test_the_code_before_the_change_is_committed_on_the_default_branch(): void
    {
        $this->fakeRepository();

        $this->client->publishPullRequest($this->publication());

        $trees = $this->sentTrees();
        $this->assertSame(['path' => 'app/ChargeOrder.php', 'mode' => '100644', 'type' => 'blob', 'content' => "<?php // before\n"], $trees[0]['tree'][0]);
        Http::assertSent(fn (Request $request): bool => $request->method() === 'PATCH' && $request->url() === self::API.'/git/refs/heads/main' && $request['sha'] === 'commit-1');
    }

    public function test_the_code_after_the_change_goes_on_the_new_branch(): void
    {
        $this->fakeRepository();

        $this->client->publishPullRequest($this->publication());

        $this->assertSame("<?php // after\n", $this->sentTrees()[1]['tree'][0]['content']);
        Http::assertSent(fn (Request $request): bool => $request->method() === 'POST' && $request->url() === self::API.'/git/refs'
            && $request['ref'] === 'refs/heads/pr/42-charge-orders' && $request['sha'] === 'commit-2');
    }

    public function test_a_file_the_pull_request_deletes_is_removed_on_the_new_branch(): void
    {
        $this->fakeRepository();

        $this->client->publishPullRequest(new GitPullRequestPublication('pr/42', 'Title', 'Body', ['app/Old.php' => "<?php // old\n"], ['app/Old.php' => null]));

        $this->assertSame(['path' => 'app/Old.php', 'mode' => '100644', 'type' => 'blob', 'sha' => null], $this->sentTrees()[1]['tree'][0]);
    }

    public function test_every_request_carries_the_token_and_the_api_headers(): void
    {
        $this->fakeRepository();

        $this->client->publishPullRequest($this->publication());

        Http::assertSent(fn (Request $request): bool => $request->hasHeader('Authorization', 'Bearer secret-token')
            && $request->hasHeader('Accept', 'application/vnd.github+json')
            && $request->hasHeader('X-GitHub-Api-Version', '2026-03-10')
            && $request->hasHeader('User-Agent', 'code-review-trainer'));
    }

    public function test_a_review_with_requested_changes_becomes_the_action_and_its_line_comments(): void
    {
        $this->fakeReview('CHANGES_REQUESTED');

        $review = $this->client->fetchReview(7);

        $this->assertSame(ReviewAction::RequestChanges, $review->action);
        $this->assertSame('The job is not idempotent.', $review->body);
        $this->assertSame([['app/ChargeOrder.php', 6, 8, 'blocker: a retry charges again']], array_map(
            fn ($comment): array => [$comment->path, $comment->lineStart, $comment->lineEnd, $comment->body],
            $review->comments,
        ));
        $this->assertSame('2026-12-10T14:20:00+00:00', $review->submittedAt->toIso8601String());
    }

    public function test_an_approved_review_approves_and_merges(): void
    {
        $this->fakeReview('APPROVED');

        $this->assertSame(ReviewAction::ApproveAndMerge, $this->client->fetchReview(7)->action);
    }

    public function test_a_review_only_with_comments_is_a_comment(): void
    {
        $this->fakeReview('COMMENTED');

        $this->assertSame(ReviewAction::Comment, $this->client->fetchReview(7)->action);
    }

    public function test_a_pending_review_is_not_a_review_yet(): void
    {
        $this->fakeReview('PENDING');

        $this->assertNull($this->client->fetchReview(7));
    }

    public function test_a_refused_request_is_a_clear_error(): void
    {
        Http::fake([self::API => Http::response(['message' => 'Bad credentials'], 401)]);

        $this->expectException(GitHostingException::class);
        $this->expectExceptionMessage('401');

        $this->client->publishPullRequest($this->publication());
    }

    public function test_an_exercise_branch_is_created_from_the_default_branch_with_the_exercise_files(): void
    {
        $this->fakeRepository(['GET '.self::API.'/git/ref/heads/exercise/16' => Http::response(['message' => 'Not Found'], 404)]);

        $this->client->prepareExerciseBranch('exercise/16', ['app/Discount.php' => "<?php // exercise\n"], 'chore: add exercise 16');

        $this->assertSame("<?php // exercise\n", $this->sentTrees()[0]['tree'][0]['content']);
        Http::assertSent(fn (Request $request): bool => $request->method() === 'POST' && $request->url() === self::API.'/git/refs' && $request['ref'] === 'refs/heads/exercise/16');
    }

    public function test_my_pull_request_against_the_exercise_branch_comes_with_its_commits_and_files(): void
    {
        $this->fakeResponses([
            'GET '.self::API.'/pulls?state=open&base=exercise%2F16&per_page=100' => Http::response([[
                'number' => 9, 'html_url' => 'https://github.com/me/training/pull/9', 'title' => 'Fix the discount rounding',
                'body' => 'Rounds half up. Tested with the unit tests.', 'head' => ['ref' => 'fix/discount-rounding', 'sha' => 'head-sha'],
            ]]),
            'GET '.self::API.'/pulls/9/commits?per_page=100' => Http::response([['sha' => 'c1', 'commit' => ['message' => 'fix(discount): round half up']]]),
            'GET '.self::API.'/commits/c1' => Http::response(['stats' => ['additions' => 3, 'deletions' => 1, 'total' => 4], 'files' => [['filename' => 'app/Discount.php']]]),
            'GET '.self::API.'/pulls/9/files?per_page=100' => Http::response([['filename' => 'app/Discount.php', 'status' => 'modified']]),
            'GET '.self::API.'/contents/app/Discount.php?ref=head-sha' => Http::response(['type' => 'file', 'encoding' => 'base64', 'content' => base64_encode("<?php // fixed\n")]),
        ]);

        $pullRequest = $this->client->findAuthorPullRequest('exercise/16');

        $this->assertSame(['fix/discount-rounding', 'Fix the discount rounding'], [$pullRequest->headBranch, $pullRequest->title]);
        $this->assertSame(['fix(discount): round half up', 4, 1], [$pullRequest->commits[0]->message, $pullRequest->commits[0]->changedLines, $pullRequest->commits[0]->changedFiles]);
        $this->assertSame(['app/Discount.php' => "<?php // fixed\n"], $pullRequest->changedFiles);
    }

    public function test_without_my_pull_request_there_is_nothing_to_send(): void
    {
        $this->fakeResponses(['GET '.self::API.'/pulls?state=open&base=exercise%2F16&per_page=100' => Http::response([])]);

        $this->assertNull($this->client->findAuthorPullRequest('exercise/16'));
    }

    private function publication(): GitPullRequestPublication
    {
        return new GitPullRequestPublication('pr/42-charge-orders', 'Charge orders in a job', 'Moves the charge to a job.', ['app/ChargeOrder.php' => "<?php // before\n"], ['app/ChargeOrder.php' => "<?php // after\n"]);
    }

    /**
     * @param  array<string, mixed>  $extra
     */
    private function fakeRepository(array $extra = []): void
    {
        $trees = 0;
        $commits = 0;
        $this->fakeResponses([
            ...$extra,
            'GET '.self::API => Http::response(['default_branch' => 'main']),
            'GET '.self::API.'/git/ref/heads/main' => Http::response(['ref' => 'refs/heads/main', 'object' => ['type' => 'commit', 'sha' => 'main-sha']]),
            'GET '.self::API.'/git/commits/main-sha' => Http::response(['sha' => 'main-sha', 'tree' => ['sha' => 'main-tree']]),
            'POST '.self::API.'/git/trees' => function () use (&$trees) {
                return Http::response(['sha' => 'tree-'.(++$trees)], 201);
            },
            'POST '.self::API.'/git/commits' => function () use (&$commits) {
                return Http::response(['sha' => 'commit-'.(++$commits)], 201);
            },
            'PATCH '.self::API.'/git/refs/heads/main' => Http::response(['object' => ['sha' => 'commit-1']]),
            'POST '.self::API.'/git/refs' => Http::response(['ref' => 'refs/heads/pr'], 201),
            'POST '.self::API.'/pulls' => Http::response(['number' => 7, 'html_url' => 'https://github.com/me/training/pull/7'], 201),
        ]);
    }

    private function fakeReview(string $state): void
    {
        $this->fakeResponses([
            'GET '.self::API.'/pulls/7/reviews?per_page=100' => Http::response([
                ['id' => 80, 'user' => ['login' => 'me'], 'body' => 'The job is not idempotent.', 'state' => $state, 'submitted_at' => '2026-12-10T14:20:00Z'],
            ]),
            'GET '.self::API.'/pulls/7/comments?per_page=100' => Http::response([
                ['pull_request_review_id' => 80, 'path' => 'app/ChargeOrder.php', 'start_line' => 6, 'line' => 8, 'side' => 'RIGHT', 'body' => 'blocker: a retry charges again'],
                ['pull_request_review_id' => 80, 'path' => 'app/ChargeOrder.php', 'start_line' => null, 'line' => 3, 'side' => 'LEFT', 'body' => 'on a removed line'],
                ['pull_request_review_id' => 99, 'path' => 'app/ChargeOrder.php', 'start_line' => null, 'line' => 2, 'side' => 'RIGHT', 'body' => 'from a pending review'],
            ]),
        ]);
    }

    /**
     * Answers by "METHOD url"; anything else is a stray request and fails the test.
     *
     * @param  array<string, mixed>  $responses
     */
    private function fakeResponses(array $responses): void
    {
        Http::fake(function (Request $request) use ($responses) {
            $response = $responses[$request->method().' '.$request->url()] ?? null;

            return $response instanceof \Closure ? $response() : $response;
        });
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function sentTrees(): array
    {
        return Collection::make(Http::recorded())
            ->filter(fn (array $pair): bool => $pair[0]->method() === 'POST' && str_ends_with($pair[0]->url(), '/git/trees'))
            ->map(fn (array $pair): array => $pair[0]->data())
            ->values()
            ->all();
    }
}
