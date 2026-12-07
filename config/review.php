<?php

declare(strict_types=1);

return [

    // Share of generated pull requests with no problem at all (spec, section 5.3).
    'clean_pull_request_ratio' => 0.25,

    // A comment counts for an issue when its line is inside the issue's lines, give or take this many lines.
    'line_tolerance' => 1,

    // First try plus new tries when the validator does not agree with the answer key.
    'max_generation_attempts' => 5,

    // The generator is told to avoid the problems of this many latest pull requests.
    'recent_pull_requests_to_avoid' => 5,

    // One is picked at random for each pull request (spec, section 5.2).
    'domains' => [
        'fundamentals: recursion, complexity, data structures, types, error handling, edge cases',
        'design: mixed responsibilities, coupling, SOLID, layered architecture',
        'database: modeling, relationships, foreign keys, indexes, transactions, locks, migrations, N+1',
        'security: authentication, authorization, SQL injection, XSS, CSRF, mass assignment, secrets',
        'APIs and HTTP: status codes, idempotency, pagination, validation, timeouts and retries',
        'architecture: design patterns, Clean Architecture, events, CQRS',
        'queues and concurrency: jobs, retries, idempotency, race conditions, locks',
        'performance and tests',
    ],

];
