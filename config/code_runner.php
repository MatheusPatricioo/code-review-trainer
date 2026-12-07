<?php

declare(strict_types=1);

return [

    'image' => env('CODE_RUNNER_IMAGE', 'php:8.3-cli'),

    'timeout_seconds' => (int) env('CODE_RUNNER_TIMEOUT_SECONDS', 5),

    'memory_limit' => env('CODE_RUNNER_MEMORY_LIMIT', '128m'),

];
