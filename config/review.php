<?php

declare(strict_types=1);

return [

    // Share of generated pull requests with no problem at all (spec, section 5.3).
    'clean_pull_request_ratio' => 0.25,

    // Difficulty (1 to 5) of the pull requests generated in batch without --difficulty.
    'difficulty_range' => [1, 3],

    // Validation: a finding of the blind reviewer counts for an issue when its lines overlap the issue's lines, give or take this many lines.
    'line_tolerance' => 1,

    // How many lines away a review comment may be and still match an answer key issue (feature 3).
    'comment_line_tolerance' => 2,

    // First try plus new tries when the validator does not agree with the answer key.
    'max_generation_attempts' => 5,

    // The generator is told to avoid the problems of this many latest pull requests.
    'recent_pull_requests_to_avoid' => 5,

    // Interleaving (feature 13): never more than this many pull requests of the same domain in a row.
    'max_same_domain_in_a_row' => 2,

    // Which actions finish a review correctly, by what the pull request has (feature 3 decisions).
    'correct_actions' => [
        'with_serious_issues' => ['request_changes'],
        'with_minor_issues_only' => ['request_changes', 'comment'],
        'without_issues' => ['approve_and_merge'],
    ],

    // dev_3 deep dive (spec, section 4.1): how many follow-up questions, one at a time.
    'deep_dive' => [
        'follow_up_questions' => (int) env('REVIEW_DEEP_DIVE_FOLLOW_UP_QUESTIONS', 3),
    ],

    // Review timer (spec, section 6.1): time without any interaction for longer than this does not count.
    'idle_limit_seconds' => 300,

    // When no ready pull request exists, the waiting page gives up after this many minutes
    // (the generation and its retries run in the queue).
    'on_demand_wait_minutes' => 10,

];
