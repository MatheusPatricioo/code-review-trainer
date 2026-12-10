<?php

declare(strict_types=1);

return [
    // The original training codebase (spec 5.5): content only, never installed or run.
    'source_path' => base_path('training-codebase'),
    // Its current state: approved correct pull requests are applied here.
    'working_path' => storage_path('app/training-codebase'),
    // Most characters of project files sent to the LLM with a pull request (about 4 characters per token). The
    // independent validator (Groq, free plan) has a small tokens-per-minute budget, so keep this modest.
    'context_max_characters' => (int) env('TRAINING_CODEBASE_CONTEXT_MAX_CHARACTERS', 24_000),
];
