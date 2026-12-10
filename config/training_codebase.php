<?php

declare(strict_types=1);

return [
    // The original training codebase (spec 5.5): content only, never installed or run.
    'source_path' => base_path('training-codebase'),
    // Its current state: approved correct pull requests are applied here.
    'working_path' => storage_path('app/training-codebase'),
    // Most characters of project files sent to the LLM with a pull request (about 4 characters per token). The
    // independent validator (Groq free plan, about 8k tokens per minute for gpt-oss-120b) must fit the context and the
    // pull request in one request, so keep this modest; raise it with a bigger validator plan.
    'context_max_characters' => (int) env('TRAINING_CODEBASE_CONTEXT_MAX_CHARACTERS', 16_000),

    // Share of pull requests that change the training codebase, by level (spec 5.5: some in dev_1, frequent in dev_2
    // and dev_3). Levels left out (reading, the AI track) always get isolated pull requests.
    'share_by_level' => [
        'dev_1' => (float) env('TRAINING_CODEBASE_SHARE_DEV_1', 0.25),
        'dev_2' => (float) env('TRAINING_CODEBASE_SHARE_DEV_2', 0.6),
        'dev_3' => (float) env('TRAINING_CODEBASE_SHARE_DEV_3', 0.6),
    ],

    // Project modules a pull request of each domain changes, the main one first (it gets the context first when the
    // size limit cuts). Domains left out (infra_docker, ci_cd) do not fit the project and stay isolated.
    'modules_by_domain' => [
        'fundamentals' => ['Orders', 'Inventory'],
        'design' => ['Orders', 'Notifications'],
        'architecture' => ['Orders', 'Payments'],
        'database' => ['Orders', 'Inventory'],
        'security' => ['Users', 'Orders'],
        'api_http' => ['Orders', 'Payments'],
        'async_concurrency' => ['Payments', 'Inventory'],
        'performance' => ['Orders', 'Inventory'],
        'testing' => ['Payments', 'Orders'],
        'observability' => ['Payments', 'Notifications'],
    ],
];
