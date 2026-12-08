<?php

declare(strict_types=1);

/*
 * Levels and difficulty (spec, sections 4.3, 8.3 and 8.4; feature 7 decisions in docs/PROGRESS.md).
 */
return [

    // The settings created the first time (the settings page changes them).
    'defaults' => [
        'mode' => env('TRAINING_DEFAULT_MODE', 'recommended'),
        'level' => env('TRAINING_DEFAULT_LEVEL', 'dev_1'),
        'difficulty' => (int) env('TRAINING_DEFAULT_DIFFICULTY', 1),
    ],

    // Difficulty inside a level.
    'difficulty' => [
        'min' => 1,
        'max' => 5,
        // Recommended mode: up after this many passed reviews in a row, down after this many failed ones.
        'raise_after_passes' => (int) env('TRAINING_RAISE_AFTER_PASSES', 3),
        'lower_after_failures' => (int) env('TRAINING_LOWER_AFTER_FAILURES', 2),
        // A new level starts at the lightest difficulty (spec 4.3); after a demotion, in the middle of the lower level.
        'after_promotion' => 1,
        'after_demotion' => 3,
    ],

    // Promotion criteria (spec, section 8.4), measured over the latest reviews of the current level.
    'promotion' => [
        'window' => (int) env('TRAINING_PROMOTION_WINDOW', 20),
        'min_average' => (float) env('TRAINING_PROMOTION_MIN_AVERAGE', 8.0),
        'min_domain_average' => (float) env('TRAINING_PROMOTION_MIN_DOMAIN_AVERAGE', 7.0),
        'max_false_positive_rate' => (float) env('TRAINING_PROMOTION_MAX_FALSE_POSITIVE_RATE', 0.10),
    ],

    // Demotion criteria (spec, section 8.4; feature 7 decisions): any one of them starts the watch.
    'demotion' => [
        // Average below max_average in the latest "window" reviews.
        'window' => (int) env('TRAINING_DEMOTION_WINDOW', 10),
        'max_average' => (float) env('TRAINING_DEMOTION_MAX_AVERAGE', 5.0),
        // A lesson of the level failed this many rounds in a row (the lesson reached the next round).
        'failed_lesson_rounds' => (int) env('TRAINING_DEMOTION_FAILED_LESSON_ROUNDS', 3),
        // With this many reviews in the level, the latest half does not beat the half before it.
        'stagnation_reviews' => (int) env('TRAINING_DEMOTION_STAGNATION_REVIEWS', 40),
        // The difficulty goes to the minimum first; the level only goes down if the criterion still holds after this many reviews.
        'watch_reviews' => (int) env('TRAINING_DEMOTION_WATCH_REVIEWS', 10),
    ],

    // Level exam (spec, section 8.3; feature 7 decisions): always core_size + adaptive_size pull requests.
    'exam' => [
        'core_size' => (int) env('TRAINING_EXAM_CORE_SIZE', 6),
        'adaptive_size' => (int) env('TRAINING_EXAM_ADAPTIVE_SIZE', 4),
        // The core keeps a fixed difficulty so attempts can be compared; the adaptive part uses the current difficulty.
        'core_difficulty' => (int) env('TRAINING_EXAM_CORE_DIFFICULTY', 3),
        // Passing needs both: the minimum in the total and in the adaptive part.
        'min_total' => (float) env('TRAINING_EXAM_MIN_TOTAL', 8.0),
        'min_adaptive' => (float) env('TRAINING_EXAM_MIN_ADAPTIVE', 7.0),
    ],

    // When the exam unlocks (spec, sections 4.3 and 8.3); before that, it can still be asked for early.
    'exam_unlock' => [
        'min_reviews' => (int) env('TRAINING_EXAM_MIN_REVIEWS', 20),
        // Average of the first early_reviews reviews of the level at least early_min_average: unlocks right away.
        'early_reviews' => (int) env('TRAINING_EXAM_EARLY_REVIEWS', 5),
        'early_min_average' => (float) env('TRAINING_EXAM_EARLY_MIN_AVERAGE', 9.0),
    ],

    // After a level change, this many reviews in the new level before the next automatic change.
    'min_reviews_between_changes' => (int) env('TRAINING_MIN_REVIEWS_BETWEEN_CHANGES', 15),

];
