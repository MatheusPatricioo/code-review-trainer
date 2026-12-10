<?php

declare(strict_types=1);

/*
 * Which provider and model run each LLM task (spec section 9.1).
 * API keys and URLs are read by Prism from its own config (GEMINI_API_KEY, GROQ_API_KEY, OLLAMA_URL...).
 * The safety rules (local only, who checks whom, no fallback for checks) are fixed in App\Enums\LlmTask.
 */

$task = fn (string $name, string $defaultProvider): array => [
    'provider' => env('LLM_'.strtoupper($name).'_PROVIDER', $defaultProvider),
    // Optional: overrides the provider's default model for this task only.
    'model' => env('LLM_'.strtoupper($name).'_MODEL'),
];

return [

    // Used for local-only tasks and as the fallback when a remote provider fails.
    'local_provider' => 'ollama',

    /*
     * per_minute / per_day: free-tier request limits, counted in the cache store (Redis).
     * A call beyond them is refused before it is sent (LlmRateLimitedException); null means no limit.
     * The defaults are reference values: check each provider's current free-tier page and adjust in .env.
     * The day window starts at the first call (rolling 24 h), not at the provider's daily reset.
     */
    'providers' => [
        // Main remote generator (free tier).
        'gemini' => [
            'model' => env('GEMINI_MODEL', 'gemini-3.5-flash-lite'),
            'per_minute' => (int) env('GEMINI_REQUESTS_PER_MINUTE', 15),
            'per_day' => (int) env('GEMINI_REQUESTS_PER_DAY', 1000),
        ],
        // Independent validator (free tier).
        'groq' => [
            'model' => env('GROQ_MODEL', 'openai/gpt-oss-120b'),
            'per_minute' => (int) env('GROQ_REQUESTS_PER_MINUTE', 30),
            'per_day' => (int) env('GROQ_REQUESTS_PER_DAY', 1000),
        ],
        // Second validator option: a ":free" model, set in .env.
        'openrouter' => [
            'model' => env('OPENROUTER_MODEL'),
            'per_minute' => (int) env('OPENROUTER_REQUESTS_PER_MINUTE', 20),
            'per_day' => (int) env('OPENROUTER_REQUESTS_PER_DAY', 50),
        ],
        // Optional and off by default (paid): no task uses it unless configured in .env.
        'anthropic' => [
            'model' => env('ANTHROPIC_MODEL'),
            'per_minute' => null,
            'per_day' => null,
        ],
        // Local model, zero cost, no limits.
        'ollama' => [
            'model' => env('OLLAMA_MODEL', 'qwen2.5-coder:7b'),
            'per_minute' => null,
            'per_day' => null,
        ],
    ],

    'tasks' => [
        'generate_pull_request' => $task('generate_pull_request', 'gemini'),
        // Public fixes only (feature 10): sums up the bug pattern of a real bug and picks its topic.
        'summarize_real_bug' => $task('summarize_real_bug', 'gemini'),
        'review_pull_request_blind' => $task('review_pull_request_blind', 'groq'),
        // OpenRouter, because the review evaluation already runs on Groq and the audit checks it.
        'audit_evaluation' => $task('audit_evaluation', 'openrouter'),
        // Groq instead of the local model of spec 9.1: it judged better in the MVP (see docs/PROGRESS.md).
        'judge_review_explanations' => $task('judge_review_explanations', 'groq'),
        'evaluate_deep_dive' => $task('evaluate_deep_dive', 'gemini'),
        'generate_teaching_exercise' => $task('generate_teaching_exercise', 'gemini'),
        // The independent validator of the teaching exercises (statement and solution): never the generator.
        'check_teaching_exercise' => $task('check_teaching_exercise', 'groq'),
        'summarize_mistake' => $task('summarize_mistake', 'ollama'),
        // Groq instead of the local model of spec 9.1: in the real tests qwen2.5:7b taught the concept wrong (see docs/PROGRESS.md).
        'explain_concept' => $task('explain_concept', 'groq'),
        'correct_exercise' => $task('correct_exercise', 'groq'),
        'generate_reading_exercise' => $task('generate_reading_exercise', 'gemini'),
        'check_function_description' => $task('check_function_description', 'groq'),
        'correct_reading_explanation' => $task('correct_reading_explanation', 'ollama'),
        'write_report_text' => $task('write_report_text', 'ollama'),
        // Always local, whatever is configured here (LlmTask::isLocalOnly).
        'extract_resume_technologies' => $task('extract_resume_technologies', 'ollama'),
        'generate_placement_questions' => $task('generate_placement_questions', 'gemini'),
        // Feature 8: judged by the validator, not by the model that wrote the questions and their answer keys.
        'evaluate_placement_answers' => $task('evaluate_placement_answers', 'groq'),
        // Feature 9 (AI track): the generator writes the challenge and its answer key; the validator checks it and judges my answers.
        'generate_concept_challenge' => $task('generate_concept_challenge', 'gemini'),
        'check_concept_challenge' => $task('check_concept_challenge', 'groq'),
        'evaluate_concept_answer' => $task('evaluate_concept_answer', 'groq'),
    ],

    'timeout_seconds' => (int) env('LLM_TIMEOUT_SECONDS', 90),

    // On "rate limited, retry after N seconds", wait and try once more when N is at most this.
    // Longer waits raise LlmRateLimitedException: a job goes back to the queue, a direct call falls back to local.
    'max_rate_limit_wait_seconds' => (int) env('LLM_MAX_RATE_LIMIT_WAIT_SECONDS', 20),

];
