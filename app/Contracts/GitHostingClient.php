<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Data\AuthorGitPullRequest;
use App\Data\FetchedGitReview;
use App\Data\GitPullRequestPublication;
use App\Data\PublishedGitPullRequest;
use App\Exceptions\GitHostingException;

/**
 * The training repository on GitHub or GitLab (spec 3.2), behind an interface like the LlmClient: fake in tests.
 */
interface GitHostingClient
{
    /**
     * Commits the "before" files on the default branch, the "after" files on a new branch and opens the pull request
     * (merge request on GitLab).
     *
     * @throws GitHostingException
     */
    public function publishPullRequest(GitPullRequestPublication $publication): PublishedGitPullRequest;

    /**
     * My latest submitted review of the pull request, or null while I have not reviewed it.
     *
     * @throws GitHostingException
     */
    public function fetchReview(int $number): ?FetchedGitReview;

    /**
     * Spec 3.2.1: creates the base branch of an exercise, from the default branch, with the exercise files.
     *
     * @param  array<string, string>  $files  path => content
     *
     * @throws GitHostingException
     */
    public function prepareExerciseBranch(string $branch, array $files, string $commitMessage): void;

    /**
     * Spec 3.2.1: the open pull request I made against the base branch, with its commits and changed files.
     *
     * @throws GitHostingException
     */
    public function findAuthorPullRequest(string $baseBranch): ?AuthorGitPullRequest;
}
