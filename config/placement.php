<?php

declare(strict_types=1);

/*
 * Placement by resume (spec, section 4.4; feature 8 decisions in docs/PROGRESS.md).
 */
return [

    // Resume upload: PDF or DOCX, kept on the local disk only until the extraction ends.
    'resume' => [
        'directory' => 'placement/resumes',
        'max_kilobytes' => (int) env('PLACEMENT_RESUME_MAX_KILOBYTES', 5120),
    ],

    // What the local model reads and returns.
    'max_resume_characters' => (int) env('PLACEMENT_MAX_RESUME_CHARACTERS', 20000),
    'max_technologies' => (int) env('PLACEMENT_MAX_TECHNOLOGIES', 30),

    // Rounds of questions: the first at the level of the resume, the follow-ups one level below each time.
    'rounds' => [
        'first_size' => (int) env('PLACEMENT_FIRST_ROUND_SIZE', 5),
        // How many questions of a round are about the declared technologies; the rest are fixed fundamentals.
        'first_resume_questions' => (int) env('PLACEMENT_FIRST_ROUND_RESUME_QUESTIONS', 3),
        'follow_up_size' => (int) env('PLACEMENT_FOLLOW_UP_ROUND_SIZE', 2),
        'follow_up_resume_questions' => (int) env('PLACEMENT_FOLLOW_UP_RESUME_QUESTIONS', 1),
    ],

    // Adjusting the starting point (spec 4.4): "most right" starts at the level, "partly right" at its lightest
    // difficulty, less than that asks a round of the level below (below dev_1: code reading, and at the limit, reading).
    'rules' => [
        'most_right_ratio' => (float) env('PLACEMENT_MOST_RIGHT_RATIO', 0.8),
        'partly_right_ratio' => (float) env('PLACEMENT_PARTLY_RIGHT_RATIO', 0.5),
        'difficulty_when_most_right' => (int) env('PLACEMENT_DIFFICULTY_WHEN_MOST_RIGHT', 3),
    ],

];
