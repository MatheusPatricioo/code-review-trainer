<?php

declare(strict_types=1);

return [

    // Size of the generated functions, in non-empty lines.
    'min_lines' => 5,
    'max_lines' => 15,

    // A traced run stops recording after this many steps (the trace feeds the step-by-step view).
    'max_trace_steps' => (int) env('READING_MAX_TRACE_STEPS', 500),

    // How many times to ask for a new exercise when one fails to run or breaks the rules.
    'max_generation_attempts' => 3,

    // One is picked at random for each exercise (spec, section 4.0).
    'constructs' => [
        'conditionals and operators (??, ?:, match, strict vs loose comparison)',
        'loops and arrays',
        'array functions (array_map, array_filter, array_reduce)',
        'recursion',
        'closures and variable scope',
        'exceptions and finally',
        'references and mutability (&, objects passed to functions)',
        'string functions',
        'integer division, modulo and type juggling',
    ],

];
