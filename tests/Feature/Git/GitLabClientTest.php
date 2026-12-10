<?php

declare(strict_types=1);

namespace Tests\Feature\Git;

use App\Data\GitPullRequestPublication;
use App\Enums\ReviewAction;
use App\Exceptions\GitHostingException;
use App\Infrastructure\Git\GitLabClient;
use Closure;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * The answers follow the examples of the GitLab REST API documentation (docs.gitlab.com/api).
 */
class GitLabClientTest extends TestCase
{
    private const string API = 'https://gitlab.com/api/v4/projects/me%2Ftraining';

    private GitLabClient $client;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
        config(['git.gitlab_api_url' => 'https://gitlab.com/api/v4', 'git.token' => 'secret-token']);
        $this->client = new GitLabClient('me/training');
    }

    public function test_publishing_opens_the_merge_request_from_a_new_branch_into_the_default_one(): void
    {
        $this->fakeProject();

        $published = $this->client->publishPullRequest($this->publication());

        $this->assertSame([7, 'https://gitlab.com/me/training/-/merge_requests/7'], [$published->number, $published->url]);
        Http::assertSent(fn (Request $request): bool => $request->url() === self::API.'/merge_requests'
            && $request['source_branch'] === 'pr/42-charge-orders' && $request['target_branch'] === 'main'
            && $request['title'] === 'Charge orders in a job' && $request['description'] === 'Moves the charge to a job.');
    }

    public function test_the_code_before_the_change_is_committed_on_the_default_branch(): void
    {
        $this->fakeProject();

        $this->client->publishPullRequest($this->publication());

        $commit = $this->sentCommits()[0];
        $this->assertSame('main', $commit['branch']);
        $this->assertSame([['action' => 'update', 'file_path' => 'app/ChargeOrder.php', 'content' => "<?php // before\n"]], $commit['actions']);
    }

    public function test_the_code_after_the_change_goes_on_a_new_branch_started_from_the_default_one(): void
    {
        $this->fakeProject();

        $this->client->publishPullRequest($this->publication());

        $commit = $this->sentCommits()[1];
        $this->assertSame(['pr/42-charge-orders', 'main'], [$commit['branch'], $commit['start_branch']]);
        $this->assertSame([
            ['action' => 'update', 'file_path' => 'app/ChargeOrder.php', 'content' => "<?php // after\n"],
            ['action' => 'create', 'file_path' => 'app/NewJob.php', 'content' => "<?php // new\n"],
        ], $commit['actions']);
    }

    public function test_every_request_carries_the_token(): void
    {
        $this->fakeProject();

        $this->client->publishPullRequest($this->publication());

        Http::assertSent(fn (Request $request): bool => $request->hasHeader('PRIVATE-TOKEN', 'secret-token'));
    }

    public function test_requested_changes_become_the_action_with_the_line_comments(): void
    {
        $this->fakeReview(detailedMergeStatus: 'requested_changes', approvedBy: []);

        $review = $this->client->fetchReview(7);

        $this->assertSame(ReviewAction::RequestChanges, $review->action);
        $this->assertSame('The job is not idempotent.', $review->body);
        $this->assertSame([['app/ChargeOrder.php', 6, 8, 'blocker: a retry charges again']], array_map(
            fn ($comment): array => [$comment->path, $comment->lineStart, $comment->lineEnd, $comment->body],
            $review->comments,
        ));
    }

    public function test_an_approval_approves_and_merges(): void
    {
        $this->fakeReview(detailedMergeStatus: 'mergeable', approvedBy: [['user' => ['username' => 'me'], 'approved_at' => '2026-12-10T15:00:00Z']]);

        $review = $this->client->fetchReview(7);

        $this->assertSame(ReviewAction::ApproveAndMerge, $review->action);
        $this->assertSame('2026-12-10T15:00:00+00:00', $review->submittedAt->toIso8601String());
    }

    public function test_only_comments_are_a_comment(): void
    {
        $this->fakeReview(detailedMergeStatus: 'mergeable', approvedBy: []);

        $this->assertSame(ReviewAction::Comment, $this->client->fetchReview(7)->action);
    }

    public function test_a_merge_request_nobody_reviewed_has_no_review(): void
    {
        $this->fakeReview(detailedMergeStatus: 'mergeable', approvedBy: [], discussions: []);

        $this->assertNull($this->client->fetchReview(7));
    }

    public function test_a_refused_request_is_a_clear_error(): void
    {
        Http::fake([self::API => Http::response(['message' => '401 Unauthorized'], 401)]);

        $this->expectException(GitHostingException::class);
        $this->expectExceptionMessage('401');

        $this->client->publishPullRequest($this->publication());
    }

    public function test_an_exercise_branch_is_forced_from_the_default_branch_with_the_exercise_files(): void
    {
        $this->fakeProject();

        $this->client->prepareExerciseBranch('exercise/16', ['app/NewJob.php' => "<?php // exercise\n"], 'chore: add exercise 16');

        $commit = $this->sentCommits()[0];
        $this->assertSame(['exercise/16', 'main', true], [$commit['branch'], $commit['start_branch'], $commit['force']]);
        $this->assertSame([['action' => 'create', 'file_path' => 'app/NewJob.php', 'content' => "<?php // exercise\n"]], $commit['actions']);
    }

    public function test_my_merge_request_against_the_exercise_branch_comes_with_its_commits_and_files(): void
    {
        $this->fakeResponses([
            'GET '.self::API.'/merge_requests?state=opened&target_branch=exercise%2F16&per_page=100' => Http::response([[
                'iid' => 9, 'web_url' => 'https://gitlab.com/me/training/-/merge_requests/9', 'title' => 'Fix the discount rounding',
                'description' => 'Rounds half up.', 'source_branch' => 'fix/discount-rounding', 'sha' => 'head-sha',
            ]]),
            'GET '.self::API.'/merge_requests/9/commits?per_page=100' => Http::response([['id' => 'c1', 'title' => 'fix(discount): round half up', 'message' => "fix(discount): round half up\n"]]),
            'GET '.self::API.'/repository/commits/c1?stats=true' => Http::response(['id' => 'c1', 'stats' => ['additions' => 3, 'deletions' => 1, 'total' => 4]]),
            'GET '.self::API.'/repository/commits/c1/diff?per_page=100' => Http::response([['new_path' => 'app/Discount.php']]),
            'GET '.self::API.'/merge_requests/9/diffs?per_page=100' => Http::response([
                ['new_path' => 'app/Discount.php', 'deleted_file' => false],
                ['new_path' => 'app/Old.php', 'deleted_file' => true],
            ]),
            'GET '.self::API.'/repository/files/app%2FDiscount.php/raw?ref=head-sha' => Http::response("<?php // fixed\n"),
        ]);

        $pullRequest = $this->client->findAuthorPullRequest('exercise/16');

        $this->assertSame(['fix/discount-rounding', 'Rounds half up.'], [$pullRequest->headBranch, $pullRequest->description]);
        $this->assertSame(['fix(discount): round half up', 4, 1], [$pullRequest->commits[0]->message, $pullRequest->commits[0]->changedLines, $pullRequest->commits[0]->changedFiles]);
        $this->assertSame(['app/Discount.php' => "<?php // fixed\n"], $pullRequest->changedFiles);
    }

    public function test_without_my_merge_request_there_is_nothing_to_send(): void
    {
        $this->fakeResponses(['GET '.self::API.'/merge_requests?state=opened&target_branch=exercise%2F16&per_page=100' => Http::response([])]);

        $this->assertNull($this->client->findAuthorPullRequest('exercise/16'));
    }

    private function publication(): GitPullRequestPublication
    {
        return new GitPullRequestPublication(
            'pr/42-charge-orders',
            'Charge orders in a job',
            'Moves the charge to a job.',
            ['app/ChargeOrder.php' => "<?php // before\n", 'app/NewJob.php' => null],
            ['app/ChargeOrder.php' => "<?php // after\n", 'app/NewJob.php' => "<?php // new\n"],
        );
    }

    private function fakeProject(): void
    {
        $this->fakeResponses([
            'GET '.self::API => Http::response(['default_branch' => 'main']),
            // app/ChargeOrder.php exists on main; app/NewJob.php does not.
            'HEAD '.self::API.'/repository/files/app%2FChargeOrder.php?ref=main' => Http::response('', 200),
            'HEAD '.self::API.'/repository/files/app%2FNewJob.php?ref=main' => Http::response('', 404),
            'POST '.self::API.'/repository/commits' => Http::response(['id' => 'commit-sha'], 201),
            'POST '.self::API.'/merge_requests' => Http::response(['iid' => 7, 'web_url' => 'https://gitlab.com/me/training/-/merge_requests/7'], 201),
        ]);
    }

    /**
     * @param  list<array<string, mixed>>  $approvedBy
     * @param  list<array<string, mixed>>|null  $discussions
     */
    private function fakeReview(string $detailedMergeStatus, array $approvedBy, ?array $discussions = null): void
    {
        $this->fakeResponses([
            'GET '.self::API.'/merge_requests/7' => Http::response(['iid' => 7, 'detailed_merge_status' => $detailedMergeStatus]),
            'GET '.self::API.'/merge_requests/7/approvals' => Http::response(['approved' => $approvedBy !== [], 'approved_by' => $approvedBy]),
            'GET '.self::API.'/merge_requests/7/discussions?per_page=100' => Http::response($discussions ?? [
                ['id' => 'd1', 'individual_note' => false, 'notes' => [[
                    'id' => 1, 'type' => 'DiffNote', 'body' => 'blocker: a retry charges again', 'system' => false, 'created_at' => '2026-12-10T14:20:00Z',
                    'position' => ['new_path' => 'app/ChargeOrder.php', 'new_line' => 8, 'old_line' => null, 'line_range' => ['start' => ['new_line' => 6], 'end' => ['new_line' => 8]]],
                ]]],
                ['id' => 'd2', 'individual_note' => false, 'notes' => [[
                    'id' => 2, 'type' => 'DiffNote', 'body' => 'on a removed line', 'system' => false, 'created_at' => '2026-12-10T14:21:00Z',
                    'position' => ['new_path' => 'app/ChargeOrder.php', 'new_line' => null, 'old_line' => 3],
                ]]],
                ['id' => 'd3', 'individual_note' => true, 'notes' => [['id' => 3, 'type' => null, 'body' => 'The job is not idempotent.', 'system' => false, 'created_at' => '2026-12-10T14:22:00Z']]],
                ['id' => 'd4', 'individual_note' => true, 'notes' => [['id' => 4, 'type' => null, 'body' => 'requested changes', 'system' => true, 'created_at' => '2026-12-10T14:23:00Z']]],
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

            return $response instanceof Closure ? $response() : $response;
        });
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function sentCommits(): array
    {
        return Collection::make(Http::recorded())
            ->filter(fn (array $pair): bool => $pair[0]->method() === 'POST' && str_ends_with($pair[0]->url(), '/repository/commits'))
            ->map(fn (array $pair): array => $pair[0]->data())
            ->values()
            ->all();
    }
}
