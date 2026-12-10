<?php

declare(strict_types=1);

return [
    // The original training codebase (spec 5.5): content only, never installed or run.
    'source_path' => base_path('training-codebase'),
    // Its current state: approved correct pull requests are applied here.
    'working_path' => storage_path('app/training-codebase'),
];
