<?php

declare(strict_types=1);

namespace App\Infrastructure\Git;

use App\Contracts\GitHostingClient;
use App\Data\AuthorGitCommit;
use App\Data\AuthorGitPullRequest;
use App\Data\FetchedGitReview;
use App\Data\FetchedGitReviewComment;
use App\Data\GitPullRequestPublication;
use App\Data\PublishedGitPullRequest;
use App\Enums\ReviewAction;
use App\Exceptions\GitHostingException;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * GitLab REST API (docs.gitlab.com/api), checked endpoint by endpoint: one commit with several file actions per
 * branch, merge requests, approvals and discussions.
 *
 * GitLab has no single "review" object: an approval approves, the "requested_changes" merge status requests changes,
 * and line notes alone are a comment.
 */
final class GitLabClient implements GitHostingClient
{
    public function __construct(private readonly string $repository) {}

    public function publishPullRequest(GitPullRequestPublication $publication): PublishedGitPullRequest
    {
        $defaultBranch = $this->defaultBranch();
        $this->commit(
            ['branch' => $defaultBranch, 'commit_message' => "chore: prepare \"{$publication->title}\""],
            $publication->baseFiles,
            fn (string $path): bool => $this->exists($path, $defaultBranch),
        );
        $this->commit(
            ['branch' => $publication->branch, 'start_branch' => $defaultBranch, 'commit_message' => $publication->title],
            $publication->headFiles,
            fn (string $path): bool => ($publication->baseFiles[$path] ?? null) !== null,
        );

        $mergeRequest = $this->send('post', '/merge_requests', [
            'source_branch' => $publication->branch, 'target_branch' => $defaultBranch,
            'title' => $publication->title, 'description' => $publication->description,
        ])->json();

        return new PublishedGitPullRequest((int) $mergeRequest['iid'], (string) $mergeRequest['web_url']);
    }

    public function fetchReview(int $number): ?FetchedGitReview
    {
        $status = (string) $this->send('get', "/merge_requests/{$number}")->json('detailed_merge_status');
        $approvals = (array) $this->send('get', "/merge_requests/{$number}/approvals")->json('approved_by', []);
        $comments = [];
        $bodies = [];
        $times = array_map(fn (array $approval): string => (string) $approval['approved_at'], $approvals);

        foreach ((array) $this->send('get', "/merge_requests/{$number}/discussions?per_page=100")->json() as $discussion) {
            foreach ($discussion['notes'] ?? [] as $note) {
                if ($note['system'] ?? false) {
                    continue;
                }

                $times[] = (string) $note['created_at'];
                $position = $note['position'] ?? null;

                if ($position === null) {
                    $bodies[] = trim((string) $note['body']);
                } elseif (isset($position['new_line'])) {
                    // Only lines of the file after the change, the ones the evaluation compares with.
                    $comments[] = new FetchedGitReviewComment(
                        (string) $position['new_path'],
                        (int) ($position['line_range']['start']['new_line'] ?? $position['new_line']),
                        (int) ($position['line_range']['end']['new_line'] ?? $position['new_line']),
                        (string) $note['body'],
                    );
                }
            }
        }

        $action = match (true) {
            $status === 'requested_changes' => ReviewAction::RequestChanges,
            $approvals !== [] => ReviewAction::ApproveAndMerge,
            $comments !== [] || $bodies !== [] => ReviewAction::Comment,
            default => null,
        };

        if ($action === null) {
            return null;
        }

        rsort($times);

        return new FetchedGitReview($action, implode("\n\n", array_filter($bodies)), $comments, CarbonImmutable::parse($times[0] ?? 'now'));
    }

    public function prepareExerciseBranch(string $branch, array $files, string $commitMessage): void
    {
        $defaultBranch = $this->defaultBranch();

        // force: preparing the same exercise again starts its branch over from the default branch.
        $this->commit(
            ['branch' => $branch, 'start_branch' => $defaultBranch, 'force' => true, 'commit_message' => $commitMessage],
            $files,
            fn (string $path): bool => $this->exists($path, $defaultBranch),
        );
    }

    public function findAuthorPullRequest(string $baseBranch): ?AuthorGitPullRequest
    {
        $mergeRequests = (array) $this->send('get', '/merge_requests?'.http_build_query(['state' => 'opened', 'target_branch' => $baseBranch, 'per_page' => 100]))->json();

        if ($mergeRequests === []) {
            return null;
        }

        $mergeRequest = $mergeRequests[0];
        $number = (int) $mergeRequest['iid'];
        $commitList = (array) $this->send('get', "/merge_requests/{$number}/commits?per_page=100")->json();

        // The documentation shows both a plain list and an object with "commits".
        $commits = array_map(function (array $commit): AuthorGitCommit {
            $stats = $this->send('get', "/repository/commits/{$commit['id']}?stats=true")->json('stats');
            $files = (array) $this->send('get', "/repository/commits/{$commit['id']}/diff?per_page=100")->json();

            return new AuthorGitCommit(trim((string) $commit['message']), (int) ($stats['total'] ?? 0), count($files));
        }, (array) ($commitList['commits'] ?? $commitList));

        $changedFiles = [];

        foreach ((array) $this->send('get', "/merge_requests/{$number}/diffs?per_page=100")->json() as $diff) {
            if (! ($diff['deleted_file'] ?? false)) {
                $path = (string) $diff['new_path'];
                $changedFiles[$path] = $this->send('get', '/repository/files/'.rawurlencode($path).'/raw?ref='.rawurlencode((string) $mergeRequest['sha']))->body();
            }
        }

        return new AuthorGitPullRequest($number, (string) $mergeRequest['web_url'], (string) $mergeRequest['title'], (string) ($mergeRequest['description'] ?? ''), (string) $mergeRequest['source_branch'], $commits, $changedFiles);
    }

    private function defaultBranch(): string
    {
        return (string) $this->send('get', '')->json('default_branch');
    }

    private function exists(string $path, string $branch): bool
    {
        return $this->request('head', '/repository/files/'.rawurlencode($path).'?ref='.rawurlencode($branch))->successful();
    }

    /**
     * One commit with an action per file: content to write (create or update), null to delete (only when it exists).
     *
     * @param  array<string, mixed>  $commit
     * @param  array<string, string|null>  $files
     * @param  callable(string): bool  $exists
     */
    private function commit(array $commit, array $files, callable $exists): void
    {
        $actions = [];

        foreach ($files as $path => $content) {
            $existing = $exists($path);

            if ($content !== null) {
                $actions[] = ['action' => $existing ? 'update' : 'create', 'file_path' => $path, 'content' => $content];
            } elseif ($existing) {
                $actions[] = ['action' => 'delete', 'file_path' => $path];
            }
        }

        $this->send('post', '/repository/commits', [...$commit, 'actions' => $actions, 'allow_empty' => $actions === []]);
    }

    /**
     * @param  array<string, mixed>  $body
     *
     * @throws GitHostingException
     */
    private function send(string $method, string $path, array $body = []): Response
    {
        $response = $this->request($method, $path, $body);

        if (! $response->successful()) {
            throw new GitHostingException("GitLab answered {$response->status()} to {$method} {$path}: ".json_encode($response->json('message', '')));
        }

        return $response;
    }

    /**
     * @param  array<string, mixed>  $body
     */
    private function request(string $method, string $path, array $body = []): Response
    {
        try {
            // Without a query array: Guzzle would replace the query string already in the path.
            return $this->client()->{$method}('/projects/'.rawurlencode($this->repository).$path, in_array($method, ['get', 'head'], true) ? null : $body);
        } catch (ConnectionException $exception) {
            throw new GitHostingException("GitLab did not answer: {$exception->getMessage()}", previous: $exception);
        }
    }

    private function client(): PendingRequest
    {
        return Http::baseUrl((string) config('git.gitlab_api_url'))
            ->withHeaders(['PRIVATE-TOKEN' => (string) config('git.token')])
            ->acceptJson()
            ->timeout((int) config('git.timeout_seconds'));
    }
}
