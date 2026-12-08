<?php

declare(strict_types=1);

return [

    // Dashboard (spec, section 8.1): how many reviews the moving average of the score covers.
    'moving_average_window' => (int) env('PROGRESS_MOVING_AVERAGE_WINDOW', 5),

    // Weak topics: lowest average score among the topics with at least this many reviews.
    'weak_topics' => [
        'min_reviews' => (int) env('PROGRESS_WEAK_TOPICS_MIN_REVIEWS', 2),
        'limit' => 5,
    ],

];
