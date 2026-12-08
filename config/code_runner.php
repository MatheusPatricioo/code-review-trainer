<?php

declare(strict_types=1);

return [

    // The isolated code-runner service (docker/code-runner). Its own time limit per run is CODE_RUNNER_TIMEOUT_SECONDS.
    'url' => env('CODE_RUNNER_URL', 'http://code-runner:8080'),

    // How long the app waits for an answer: the run time limit plus room for PHPUnit to start.
    'request_timeout_seconds' => (int) env('CODE_RUNNER_REQUEST_TIMEOUT_SECONDS', 20),

];
