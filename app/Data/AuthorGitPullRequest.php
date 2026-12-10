<?php

declare(strict_types=1);

namespace App\Data;

/**
 * Spec 3.2.1: the pull request I opened as the author of an exercise fix.
 */
final readonly class AuthorGitPullRequest
{
    /**
     * @param  list<AuthorGitCommit>  $commits
     * @param  array<string, string>  $changedFiles  path => content at the head of my branch
     */
    public function __construct(
        public int $number,
        public string $url,
        public string $title,
        public string $description,
        public string $headBranch,
        public array $commits,
        public array $changedFiles,
    ) {}
}
