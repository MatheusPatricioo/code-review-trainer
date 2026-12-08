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
    ],

];
