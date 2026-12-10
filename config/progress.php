<?php

declare(strict_types=1);

return [

    // Dashboard (spec, section 8.1): how many reviews the moving average of the score covers.
    'moving_average_window' => (int) env('PROGRESS_MOVING_AVERAGE_WINDOW', 5),

    // Spaced repetition (feature 13): days until each review of a topic, starting at a failed review; after the last one, it repeats.
    'review_intervals_days' => array_map(intval(...), explode(',', (string) env('PROGRESS_REVIEW_INTERVALS_DAYS', '1,3,7,14,30'))),

    // How often a new pull request goes to a weak topic when no review is due (0 to 1); the rest keeps the variety.
    'weak_topic_chance' => (float) env('PROGRESS_WEAK_TOPIC_CHANCE', 0.5),

    // Deliberate practice (feature 13): the radar area of the next pull request is drawn with a weight of 100 minus
    // its score; an area without any result counts as this score.
    'radar_unknown_area_score' => (int) env('PROGRESS_RADAR_UNKNOWN_AREA_SCORE', 50),

    // Weak topics: lowest average score among the topics with at least this many reviews.
    'weak_topics' => [
        'min_reviews' => (int) env('PROGRESS_WEAK_TOPICS_MIN_REVIEWS', 2),
        'limit' => 5,
    ],

];
