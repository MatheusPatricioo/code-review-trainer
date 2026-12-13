<?php

declare(strict_types=1);

return [

    // The kinds of exercise that may be generated (App\Enums\ReadingExerciseType).
    'types' => [
        'predict_output',
        'trace_variable',
        'count_iterations',
        'which_branch',
        'explain_function',
        'name_mismatch',
    ],

    // Constructs of section 4.0, in the order they are learned. The text goes to the generation prompt.
    'constructs' => [
        'conditionals' => 'conditionals and operators (??, ?:, match, strict vs loose comparison)',
        'loops_and_arrays' => 'loops and arrays',
        'array_functions' => 'array functions (array_map, array_filter, array_reduce) and Laravel Collections',
        'recursion' => 'recursion',
        'closures_and_scope' => 'closures and variable scope',
        'exceptions' => 'exceptions and finally',
        'references' => 'references and mutability (&, objects passed to functions)',
        'job_retries' => 'simple asynchronous code: what a job does when it runs again',
    ],

    // The name the screens show for each construct above (the text above goes to the prompts).
    'construct_labels' => [
        'conditionals' => 'Condicionais e operadores',
        'loops_and_arrays' => 'Laços e arrays',
        'array_functions' => 'Funções de array e Collections',
        'recursion' => 'Recursão',
        'closures_and_scope' => 'Closures e escopo',
        'exceptions' => 'Exceções e finally',
        'references' => 'Referências e mutabilidade',
        'job_retries' => 'Jobs que rodam de novo',
    ],

    // Size and constructs grow together (section 4.0): ~5 lines, ~15, ~30, then small classes.
    // A stage offers the constructs it unlocks plus every construct of the stages before it.
    // count_iterations waits for loops (stage 2): in a 5-line conditional every line runs once at most.
    'stages' => [
        1 => ['min_lines' => 3, 'max_lines' => 7, 'shape' => 'function', 'unlocks' => ['conditionals'], 'excluded_types' => ['count_iterations']],
        2 => ['min_lines' => 5, 'max_lines' => 12, 'shape' => 'function', 'unlocks' => ['loops_and_arrays']],
        3 => ['min_lines' => 8, 'max_lines' => 16, 'shape' => 'function', 'unlocks' => ['array_functions']],
        4 => ['min_lines' => 10, 'max_lines' => 22, 'shape' => 'function', 'unlocks' => ['recursion', 'closures_and_scope']],
        5 => ['min_lines' => 15, 'max_lines' => 30, 'shape' => 'function', 'unlocks' => ['exceptions', 'references']],
        6 => ['min_lines' => 20, 'max_lines' => 40, 'shape' => 'class', 'unlocks' => ['job_retries']],
    ],

    // Adaptive difficulty inside the level (section 4.3): up after doing well, down after missing in a row.
    // Warm-up attempts do not move the stage.
    'progression' => [
        'advance_window' => 5,
        'advance_min_correct' => 4,
        'fall_back_after_wrong_in_a_row' => 3,
    ],

    // Passing to dev_1 (section 4.0). The level exam is feature 7. Warm-up attempts do not count.
    'promotion' => [
        'recent_window' => 30,
        'min_recent_accuracy' => 0.85,
        'min_construct_accuracy' => 0.70,
        'min_attempts_per_construct' => 5,
        'explanation_window' => 5,
        'min_explanation_score' => 7.0,
    ],

    // explain_function: the name the function gets, so I read the body and not the name (one is picked at random).
    'neutral_names' => ['functionA', 'functionB', 'functionC', 'functionD'],

    // How many non-empty lines the generated code may be above or below the stage size.
    'line_tolerance' => 2,

    // "Aquecer": how many reading exercises a warm-up has. Warm-ups never move the stage or count for passing.
    'warm_up_size' => 5,

    // An explanation passes with this score (0 to 10).
    'explanation_pass_score' => 7.0,

    // A traced run stops recording after this many steps (the trace feeds the step-by-step view).
    'max_trace_steps' => (int) env('READING_MAX_TRACE_STEPS', 500),

    // On demand: how long the waiting page waits for a generated exercise before giving up.
    'on_demand_wait_minutes' => 5,

    // How many times to ask for a new exercise when one fails to run, times out or is ambiguous.
    'max_generation_attempts' => 5,

    // Reading level exam (feature 7 decisions): exercises answered by running the code; passing records the passage to dev_1.
    'exam' => [
        'core_size' => (int) env('READING_EXAM_CORE_SIZE', 6),
        'adaptive_size' => (int) env('READING_EXAM_ADAPTIVE_SIZE', 4),
        'min_total_accuracy' => (float) env('READING_EXAM_MIN_TOTAL_ACCURACY', 0.85),
        'min_adaptive_accuracy' => (float) env('READING_EXAM_MIN_ADAPTIVE_ACCURACY', 0.70),
    ],

    // After a failed reading exam, each failed construct needs min_correct right answers among its last "window" exercises.
    'reinforcement' => [
        'window' => (int) env('READING_REINFORCEMENT_WINDOW', 5),
        'min_correct' => (int) env('READING_REINFORCEMENT_MIN_CORRECT', 4),
    ],

];
