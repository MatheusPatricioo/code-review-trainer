<?php

declare(strict_types=1);

/*
 * Which provider and model play each role. Keys and URLs are read by Prism from
 * config/prism.php (GEMINI_API_KEY, GROQ_API_KEY...). Each task's role is fixed
 * in App\Enums\LlmTask, so validation can never be routed to the generator.
 */
return [

    'roles' => [
        'generator' => [
            'provider' => env('LLM_GENERATOR_PROVIDER', 'gemini'),
            'model' => env('LLM_GENERATOR_MODEL', 'gemini-3.5-flash-lite'),
        ],
        'validator' => [
            'provider' => env('LLM_VALIDATOR_PROVIDER', 'groq'),
            'model' => env('LLM_VALIDATOR_MODEL', 'openai/gpt-oss-120b'),
        ],
    ],

    'timeout_seconds' => (int) env('LLM_TIMEOUT_SECONDS', 90),

    // On "rate limited, retry after N seconds", wait and try once more when N is at most this.
    // Longer waits fail right away with a clear error (the request is synchronous in the MVP).
    'max_rate_limit_wait_seconds' => (int) env('LLM_MAX_RATE_LIMIT_WAIT_SECONDS', 20),

];
