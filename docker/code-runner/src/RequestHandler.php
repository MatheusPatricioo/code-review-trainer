<?php

declare(strict_types=1);

namespace CodeRunner;

/**
 * The HTTP routes of the code-runner: run a script, lint it or run tests against a solution.
 */
final class RequestHandler
{
    public function __construct(
        private readonly Sandbox $sandbox,
        private readonly int $maxCodeBytes,
    ) {}

    public function handle(string $method, string $path, string $body): Response
    {
        if ($method === 'GET' && $path === '/health') {
            return new Response(200, ['status' => 'ok']);
        }

        $requiredFields = match ($path) {
            '/run', '/lint' => ['code'],
            '/test' => ['solution', 'tests'],
            default => null,
        };

        if ($method !== 'POST' || $requiredFields === null) {
            return Response::error(404, 'Unknown route.');
        }

        $input = json_decode($body, true);

        if (! is_array($input)) {
            return Response::error(400, 'The body must be a JSON object.');
        }

        foreach ($requiredFields as $field) {
            if (! is_string($input[$field] ?? null)) {
                return Response::error(400, "The field \"{$field}\" must be a string.");
            }

            if (strlen($input[$field]) > $this->maxCodeBytes) {
                return Response::error(413, "The field \"{$field}\" is larger than {$this->maxCodeBytes} bytes.");
            }
        }

        $result = match ($path) {
            '/run' => $this->sandbox->runScript($input['code']),
            '/lint' => $this->sandbox->lint($input['code']),
            '/test' => $this->sandbox->runTests($input['solution'], $input['tests']),
        };

        return new Response(200, $result->toArray());
    }
}
