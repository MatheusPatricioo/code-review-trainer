<?php

declare(strict_types=1);

/*
 * Domains and topics of the pull requests, by track (spec, section 5.2). The topics are examples, not a closed list.
 * The AI track topics live in config/tracks/ai.php (spec, section 4.2).
 */
return [

    'main' => [
        'fundamentals' => [
            'recursion (base case, depth, recursion vs iteration)', 'algorithmic complexity', 'data structures',
            'types and strict typing', 'immutability', 'error and exception handling', 'edge cases', 'off-by-one errors',
        ],
        'design' => [
            'mixed responsibilities', 'coupling', 'SOLID principles', 'wrong abstractions', 'misleading names',
            'duplication', 'layered architecture violations',
        ],
        'architecture' => [
            'design patterns and when not to use them (Strategy, Factory, Repository, Adapter, Decorator, Observer, Command, Pipeline, Service Layer)',
            'Clean Architecture', 'DDD (entities, value objects, aggregates)', 'modular monolith vs microservices',
            'event-driven architecture', 'CQRS', 'communication between services',
        ],
        'database' => [
            'data modeling (a table vs a column)', 'normalization and denormalization', 'relationships (1:1, 1:N, N:N, pivot tables)',
            'foreign keys and on delete', 'indexes', 'column types', 'transactions', 'locks', 'safe migrations', 'N+1 queries', 'slow queries',
        ],
        'security' => [
            'authentication (sessions, tokens, JWT signature, expiration, refresh and storage)', 'authorization (policies, IDOR)',
            'password hashing', 'SQL injection', 'XSS', 'CSRF', 'mass assignment', 'secrets in code', 'input validation',
            'sensitive data exposure',
        ],
        'api_http' => [
            'status codes', 'HTTP verbs', 'idempotency', 'pagination', 'versioning', 'request validation', 'response contracts',
            'rate limiting', 'timeouts and retries in external calls',
        ],
        'async_concurrency' => [
            'queues and jobs (dispatch, workers, tries, backoff, timeout)', 'job idempotency', 'retries and dead letters',
            'job batches and chains', 'events and listeners', 'eventual consistency',
            'parallel and concurrent programming (processes vs threads, Octane and Hyperf shared state)', 'race conditions',
            'locks (atomic, Redis distributed, lockForUpdate)', 'deadlocks', 'atomic operations', 'scheduler',
        ],
        'infra_docker' => [
            'Dockerfile layers and build cache', 'multi-stage builds', 'base images', 'volumes', 'environment variables and secrets',
            'docker-compose', 'healthchecks', 'container networking', 'running as root',
        ],
        'ci_cd' => [
            'pipeline stages (build, tests, lint, static analysis)', 'dependency cache', 'secrets in the pipeline', 'deploy and rollback',
            'migrations during deploy', 'staging and production environments', 'zero-downtime deploys',
        ],
        'performance' => [
            'caching (invalidation, stampede)', 'loading more than needed', 'memory usage', 'queries in loops', 'hidden complexity',
        ],
        'testing' => [
            'tests that test nothing', 'weak assertions', 'too many mocks', 'fragile tests', 'important case not covered',
            'tests that depend on order',
        ],
        'observability' => [
            'swallowed errors', 'useless logs or logs with sensitive data', 'logs without context', 'silent failures',
        ],
    ],

    'ai' => (require __DIR__.'/tracks/ai.php')['domains'],

];
