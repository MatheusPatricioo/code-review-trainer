<?php

declare(strict_types=1);

return [

    // The audit agrees with the evaluation with the same pass or fail decision and a score difference up to this (spec, section 8.9).
    'score_tolerance' => (float) env('AUDIT_SCORE_TOLERANCE', 1.0),

    // Below this agreement rate, the dashboard warns that the evaluation prompts need adjusting.
    'min_agreement' => (float) env('AUDIT_MIN_AGREEMENT', 0.85),

    // How many answer keys each audit run checks, besides the sample of reviews.
    'answer_key_sample' => (int) env('AUDIT_ANSWER_KEY_SAMPLE', 5),

    // The weekly audit run (OpenRouter's free plan allows about 50 calls a day).
    'scheduled_sample' => (int) env('AUDIT_SCHEDULED_SAMPLE', 20),

];
