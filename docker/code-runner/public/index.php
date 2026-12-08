<?php

declare(strict_types=1);

use CodeRunner\RequestHandler;
use CodeRunner\Sandbox;

require dirname(__DIR__).'/vendor/autoload.php';

$handler = new RequestHandler(
    new Sandbox(
        workRoot: sys_get_temp_dir(),
        phpunitBinary: dirname(__DIR__).'/vendor/bin/phpunit',
        phpunitVendorDirectory: dirname(__DIR__).'/vendor',
        timeoutSeconds: (int) (getenv('CODE_RUNNER_TIMEOUT_SECONDS') ?: 5),
        maxOutputBytes: (int) (getenv('CODE_RUNNER_MAX_OUTPUT_BYTES') ?: 1_000_000),
    ),
    maxCodeBytes: (int) (getenv('CODE_RUNNER_MAX_CODE_BYTES') ?: 200_000),
);

$response = $handler->handle(
    (string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'),
    (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH),
    (string) file_get_contents('php://input'),
);

http_response_code($response->status);
header('Content-Type: application/json');

echo json_encode($response->body, JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR);
