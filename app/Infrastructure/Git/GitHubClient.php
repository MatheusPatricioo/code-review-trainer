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
 * GitHub REST API (docs.github.com/en/rest), checked endpoint by endpoint: the Git database (refs, commits, trees)
 * to write the code, pulls, reviews and review comments to read my review.
 */
final class GitHubClient implements GitHostingClient
{
    /** Review states that are a submitted review; the documented review events are APPROVE, REQUEST_CHANGES and COMMENT. */
    private const array ACTIONS = [
        'APPROVED' => ReviewAction::ApproveAndMerge,
        'CHANGES_REQUESTED' => ReviewAction::RequestChanges,
        'COMMENTED' => ReviewAction::Comment,
    ];

    public function __construct(private readonly string $repository) {}

    public function publishPullRequest(GitPullRequestPublication $publication): PublishedGitPullRequest
    {
        $defaultBranch = $this->defaultBranch();
        [$baseCommit, $baseTree] = $this->commitFiles($this->branchHead($defaultBranch), $publication->baseFiles, "chore: prepare \"{$publication->title}\"", fn (string $path): bool => $this->exists($path, $defaultBranch));
        $this->send('patch', "/git/refs/heads/{$defaultBranch}", ['sha' => $baseCommit]);

        [$headCommit] = $this->commitFiles($baseCommit, $publication->headFiles, $publication->title, fn (string $path): bool => ($publication->baseFiles[$path] ?? null) !== null, $baseTree);
        $this->send('post', '/git/refs', ['ref' => "refs/heads/{$publication->branch}", 'sha' => $headCommit]);

        $pullRequest = $this->send('post', '/pulls', ['title' => $publication->title, 'body' => $publication->description, 'head' => $publication->branch, 'base' => $defaultBranch])->json();

        return new PublishedGitPullRequest((int) $pullRequest['number'], (string) $pullRequest['html_url']);
    }

    public function fetchReview(int $number): ?FetchedGitReview
    {
        $submitted = array_values(array_filter(
            (array) $this->send('get', "/pulls/{$number}/reviews?per_page=100")->json(),
            fn (array $review): bool => isset(self::ACTIONS[$review['state'] ?? '']),
        ));

        if ($submitted === []) {
            return null;
        }

        // Reviews come in chronological order: the last one decides the action.
        $latest = $submitted[count($submitted) - 1];
        $reviewIds = array_column($submitted, 'id');
        $comments = [];

        foreach ((array) $this->send('get', "/pulls/{$number}/comments?per_page=100")->json() as $comment) {
            // Only lines of the file after the change (RIGHT), the ones the evaluation compares with.
            if (! in_array($comment['pull_request_review_id'] ?? null, $reviewIds, true) || ($comment['side'] ?? 'RIGHT') !== 'RIGHT' || ! isset($comment['line'])) {
                continue;
            }

            $comments[] = new FetchedGitReviewComment((string) $comment['path'], (int) ($comment['start_line'] ?? $comment['line']), (int) $comment['line'], (string) $comment['body']);
        }

        return new FetchedGitReview(
            self::ACTIONS[$latest['state']],
            trim(implode("\n\n", array_filter(array_map(fn (array $review): string => trim((string) ($review['body'] ?? '')), $submitted)))),
            $comments,
            CarbonImmutable::parse((string) $latest['submitted_at']),
        );
    }

    public function prepareExerciseBranch(string $branch, array $files, string $commitMessage): void
    {
        $defaultBranch = $this->defaultBranch();
        [$commit] = $this->commitFiles($this->branchHead($defaultBranch), $files, $commitMessage, fn (): bool => false);

        // Preparing the same exercise again starts its branch over.
        $this->branchExists($branch)
            ? $this->send('patch', "/git/refs/heads/{$branch}", ['sha' => $commit, 'force' => true])
            : $this->send('post', '/git/refs', ['ref' => "refs/heads/{$branch}", 'sha' => $commit]);
    }

    public function findAuthorPullRequest(string $baseBranch): ?AuthorGitPullRequest
    {
        $pullRequests = (array) $this->send('get', '/pulls?'.http_build_query(['state' => 'open', 'base' => $baseBranch, 'per_page' => 100]))->json();

        if ($pullRequests === []) {
            return null;
        }

        $pullRequest = $pullRequests[0];
        $number = (int) $pullRequest['number'];

        $commits = array_map(function (array $commit): AuthorGitCommit {
            $details = $this->send('get', "/commits/{$commit['sha']}")->json();

            return new AuthorGitCommit((string) $commit['commit']['message'], (int) ($details['stats']['total'] ?? 0), count((array) ($details['files'] ?? [])));
        }, (array) $this->send('get', "/pulls/{$number}/commits?per_page=100")->json());

        $changedFiles = [];

        foreach ((array) $this->send('get', "/pulls/{$number}/files?per_page=100")->json() as $file) {
            if ($file['status'] !== 'removed') {
                $content = $this->send('get', "/contents/{$file['filename']}?ref={$pullRequest['head']['sha']}")->json();
                $changedFiles[(string) $file['filename']] = (string) base64_decode((string) $content['content'], true);
            }
        }

        return new AuthorGitPullRequest($number, (string) $pullRequest['html_url'], (string) $pullRequest['title'], (string) ($pullRequest['body'] ?? ''), (string) $pullRequest['head']['ref'], $commits, $changedFiles);
    }

    private function defaultBranch(): string
    {
        return (string) $this->send('get', '')->json('default_branch');
    }

    private function branchHead(string $branch): string
    {
        return (string) $this->send('get', "/git/ref/heads/{$branch}")->json('object.sha');
    }

    private function branchExists(string $branch): bool
    {
        return $this->request('get', "/git/ref/heads/{$branch}")->successful();
    }

    private function exists(string $path, string $branch): bool
    {
        return $this->request('get', "/contents/{$path}?ref={$branch}")->successful();
    }

    /**
     * A commit on top of $parent with the files: content to write, null to delete (only when it exists).
     *
     * @param  array<string, string|null>  $files
     * @param  callable(string): bool  $exists
     * @param  string|null  $parentTree  the tree of $parent when it is already known
     * @return array{0: string, 1: string} the commit sha and its tree sha
     */
    private function commitFiles(string $parent, array $files, string $message, callable $exists, ?string $parentTree = null): array
    {
        $parentTree ??= (string) $this->send('get', "/git/commits/{$parent}")->json('tree.sha');
        $entries = [];

        foreach ($files as $path => $content) {
            if ($content !== null) {
                $entries[] = ['path' => $path, 'mode' => '100644', 'type' => 'blob', 'content' => $content];
            } elseif ($exists($path)) {
                // GitHub refuses to delete a file that does not exist.
                $entries[] = ['path' => $path, 'mode' => '100644', 'type' => 'blob', 'sha' => null];
            }
        }

        $tree = $entries === [] ? $parentTree : (string) $this->send('post', '/git/trees', ['base_tree' => $parentTree, 'tree' => $entries])->json('sha');
        $commit = (string) $this->send('post', '/git/commits', ['message' => $message, 'tree' => $tree, 'parents' => [$parent]])->json('sha');

        return [$commit, $tree];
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
            throw new GitHostingException("GitHub answered {$response->status()} to {$method} {$path}: ".$response->json('message', ''));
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
            return $this->client()->{$method}("/repos/{$this->repository}{$path}", $method === 'get' ? null : $body);
        } catch (ConnectionException $exception) {
            throw new GitHostingException("GitHub did not answer: {$exception->getMessage()}", previous: $exception);
        }
    }

    private function client(): PendingRequest
    {
        return Http::baseUrl((string) config('git.github_api_url'))
            ->withToken((string) config('git.token'))
            ->withHeaders(['X-GitHub-Api-Version' => (string) config('git.github_api_version')])
            ->accept('application/vnd.github+json')
            // GitHub refuses requests without a User-Agent.
            ->withUserAgent('code-review-trainer')
            ->timeout((int) config('git.timeout_seconds'));
    }
}
