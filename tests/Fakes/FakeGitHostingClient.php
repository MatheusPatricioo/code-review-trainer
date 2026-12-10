<?php

declare(strict_types=1);

namespace Tests\Fakes;

use App\Contracts\GitHostingClient;
use App\Data\AuthorGitPullRequest;
use App\Data\FetchedGitReview;
use App\Data\GitPullRequestPublication;
use App\Data\PublishedGitPullRequest;
use Throwable;

final class FakeGitHostingClient implements GitHostingClient
{
    /** @var list<GitPullRequestPublication> */
    public array $publications = [];

    /** @var array<string, array{files: array<string, string>, message: string}> */
    public array $exerciseBranches = [];

    /** @var array<int, FetchedGitReview> */
    private array $reviews = [];

    /** @var array<string, AuthorGitPullRequest> */
    private array $authorPullRequests = [];

    private ?Throwable $failure = null;

    public function reviewOf(int $number, FetchedGitReview $review): self
    {
        $this->reviews[$number] = $review;

        return $this;
    }

    public function authorPullRequestOn(string $baseBranch, AuthorGitPullRequest $pullRequest): self
    {
        $this->authorPullRequests[$baseBranch] = $pullRequest;

        return $this;
    }

    public function failWith(Throwable $failure): self
    {
        $this->failure = $failure;

        return $this;
    }

    public function publishPullRequest(GitPullRequestPublication $publication): PublishedGitPullRequest
    {
        $this->throwIfFailing();
        $this->publications[] = $publication;
        $number = count($this->publications);

        return new PublishedGitPullRequest($number, "https://github.com/me/training/pull/{$number}");
    }

    public function fetchReview(int $number): ?FetchedGitReview
    {
        $this->throwIfFailing();

        return $this->reviews[$number] ?? null;
    }

    public function prepareExerciseBranch(string $branch, array $files, string $commitMessage): void
    {
        $this->throwIfFailing();
        $this->exerciseBranches[$branch] = ['files' => $files, 'message' => $commitMessage];
    }

    public function findAuthorPullRequest(string $baseBranch): ?AuthorGitPullRequest
    {
        $this->throwIfFailing();

        return $this->authorPullRequests[$baseBranch] ?? null;
    }

    /**
     * Everything that went to the provider, as text: to check that no answer key leaves the machine.
     */
    public function everythingSent(): string
    {
        return (string) json_encode([$this->publications, $this->exerciseBranches], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    private function throwIfFailing(): void
    {
        if ($this->failure !== null) {
            throw $this->failure;
        }
    }
}
