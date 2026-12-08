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

    // Topics by domain (spec, section 5.2). PHP picks one topic per pull request, avoiding the
    // topics of the latest pull requests and the domain of the previous one (App\Services\PullRequests\TopicPicker).
    'topics_by_domain' => [
        'fundamentals' => ['recursion', 'algorithmic complexity', 'data structures', 'types and type juggling', 'error handling', 'edge cases'],
        'design' => ['mixed responsibilities', 'coupling', 'SOLID principles', 'layered architecture'],
        'database' => ['data modeling', 'relationships', 'foreign keys', 'indexes', 'transactions', 'migrations', 'N+1 queries'],
        'security' => ['authentication', 'authorization', 'SQL injection', 'XSS', 'CSRF', 'mass assignment', 'secrets handling'],
        'APIs and HTTP' => ['status codes', 'idempotency', 'pagination', 'input validation', 'timeouts and retries'],
        'architecture' => ['design patterns', 'Clean Architecture', 'events and listeners', 'CQRS'],
        'queues and concurrency' => ['job retries', 'job idempotency', 'race conditions', 'locks and deadlocks'],
        'performance and tests' => ['caching', 'memory usage', 'tests'],
    ],

];
