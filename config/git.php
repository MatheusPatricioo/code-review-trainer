<?php

declare(strict_types=1);

/*
 * Git mode (spec 3.2, feature 11): pull requests opened in a real training repository on GitHub or GitLab.
 * Turned on in the settings page; the token stays here, in .env, never in the database.
 */
return [
    // github or gitlab.
    'provider' => env('GIT_PROVIDER', 'github'),
    // "owner/repository" on GitHub, "group/project" on GitLab. A private repository with at least one commit.
    'repository' => env('GIT_REPOSITORY'),
    // GitHub: fine-grained token with Contents and Pull requests (read and write) on the repository.
    // GitLab: token with the "api" scope.
    'token' => env('GIT_TOKEN'),

    'github_api_url' => env('GITHUB_API_URL', 'https://api.github.com'),
    'github_api_version' => '2026-03-10',
    'gitlab_api_url' => env('GITLAB_API_URL', 'https://gitlab.com/api/v4'),
    'timeout_seconds' => (int) env('GIT_TIMEOUT_SECONDS', 20),

    // Spec 3.2.1: allowed types for branch names (<type>/<short-description>) and Conventional Commits.
    'types' => ['feat', 'fix', 'refactor', 'perf', 'test', 'docs', 'style', 'build', 'ci', 'chore'],
    // First line of a commit message, commits in an exercise and lines in a commit: more than this loses points.
    'max_commit_header_length' => 72,
    'max_commits' => 10,
    'max_commit_lines' => 200,
];
