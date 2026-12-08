<?php

declare(strict_types=1);

return [

    // Dashboard (spec, section 8.1): how many reviews the moving average of the score covers.
    'moving_average_window' => (int) env('PROGRESS_MOVING_AVERAGE_WINDOW', 5),

    // Spaced repetition (spec, section 8.5): days until each review of a mastered topic; after the last one, it repeats.
    'review_intervals_days' => array_map(intval(...), explode(',', (string) env('PROGRESS_REVIEW_INTERVALS_DAYS', '3,7,14,30'))),

    // Weak topics: lowest average score among the topics with at least this many reviews.
    'weak_topics' => [
        'min_reviews' => (int) env('PROGRESS_WEAK_TOPICS_MIN_REVIEWS', 2),
        'limit' => 5,
    ],

];
