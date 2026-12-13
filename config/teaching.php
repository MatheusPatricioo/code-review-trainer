<?php

declare(strict_types=1);

/*
 * Teaching mode (spec, section 7): what happens after a failed review.
 */
return [

    // Exercises in each round of a lesson, and how many of them must be code (fix, complete or test).
    'exercises_per_round' => 5,
    'min_code_exercises' => 3,

    // The kind of each exercise of a round, in order (easiest first). It starts by tracing code about the topic
    // (reading: what does it return, what is this variable) before asking to write any (feature 13, technique 4).
    'round_types' => ['reading', 'complete_code', 'fix_code', 'write_test', 'fix_code'],

    // The kinds the generator writes (App\Enums\ExerciseType). Reading exercises come from the reading mode.
    'generated_types' => ['fix_code', 'complete_code', 'write_test', 'concept'],

    // The ramp: the first exercise is this many difficulties below the failed pull request (never below 1),
    // and the last one is at its difficulty.
    'ramp_steps_below' => 2,

    // An exercise counts as right when solved within max_attempts_to_count attempts. The topic is mastered with
    // required_correct right in a round, the last final_streak of them in a row.
    'mastery' => [
        'required_correct' => 4,
        'final_streak' => 2,
        'max_attempts_to_count' => 2,
    ],

    // After this many wrong attempts the solution is shown and the exercise counts as wrong. Blocks have no limit:
    // they end when right or when the answer key is opened (feature 12).
    'max_attempts' => 3,

    // Blocks: every this many wrong answers, the next help step (hint, blocks, answer key) can be opened.
    'help_every_wrong_answers' => (int) env('TEACHING_HELP_EVERY_WRONG_ANSWERS', 2),

    // Failed reviews in a row that make a consolidated mistake summary (spec, section 7, last paragraph).
    'consolidated_after_failures' => 3,

    // A generated exercise that fails the checks is generated again, up to this many times.
    'max_generation_attempts' => 5,

];
