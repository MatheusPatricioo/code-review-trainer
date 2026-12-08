<?php

declare(strict_types=1);

/*
 * Review score from 0 to 10 (spec, section 6; feature 3 decisions in docs/PROGRESS.md).
 * Each metric from 0 to 1 is multiplied by its weight; each false positive takes points away; never below 0 or above 10.
 */
return [

    'weights' => [
        'detection' => 3.0,
        'verdict' => 2.0,
        'concept_answer' => 1.5,
        'severity' => 1.0,
        'comment_quality' => 0.75,
        'prioritization' => 0.75,
        'actionability' => 0.5,
        'noise' => 0.5,
        // Starts at zero (spec, section 6.1). When turned on, it only helps a review that passes.
        'time' => 0.0,
    ],

    'false_positive_penalty' => 1.0,

    // Noise (nits for each relevant comment) costs this many times more when the pull request has a blocker or major issue.
    'noise_multiplier_with_serious_issues' => 2.0,

    'passing_score' => 7.0,
    // dev_3 only (spec, section 4.1; feature 7 decisions): the deep dive takes this many of the 10 points and the
    // metrics above shrink in proportion. The depth (0 to 1) combines these components.
    'deep_dive' => [
        'weight' => 2.0,
        'components' => [
            'coverage' => 0.4,
            'technical_accuracy' => 0.25,
            'trade_offs' => 0.15,
            'follow_ups' => 0.2,
        ],
    ],

    // Reference time: (base + seconds per changed line + seconds per file) x level multiplier x (1 + step x (difficulty - 1)).
    'reference_time' => [
        'base_seconds' => 120,
        'seconds_per_changed_line' => 6,
        'seconds_per_file' => 60,
        'level_multipliers' => ['dev_1' => 1.0, 'dev_2' => 1.2, 'dev_3' => 1.4],
        'difficulty_step' => 0.1,
    ],

];
