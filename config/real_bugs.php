<?php

declare(strict_types=1);

/*
 * Real bugs adapted into the training codebase (spec 5.6, feature 10).
 */
return [
    // Share of pull requests that recreate a real bug, when one of the requested topic was imported.
    'share' => (float) env('REAL_BUGS_SHARE', 0.2),
    // Most characters of a fix sent to the LLM to summarize it.
    'max_source_characters' => (int) env('REAL_BUGS_MAX_SOURCE_CHARACTERS', 12_000),
    // GitHub REST API, read without a token (60 requests per hour): enough for a hand-picked list.
    'github_api_url' => 'https://api.github.com',
    'github_api_version' => '2026-03-10',
    'timeout_seconds' => 20,
];
