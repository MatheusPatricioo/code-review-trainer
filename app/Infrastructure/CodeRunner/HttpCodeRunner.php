<?php

declare(strict_types=1);

namespace App\Infrastructure\CodeRunner;

use App\Contracts\CodeRunner;
use App\Data\CodeRunResult;
use App\Exceptions\CodeRunnerUnavailableException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory as HttpFactory;

/**
 * Sends code to the isolated code-runner service (docker/code-runner), which has no internet access.
 */
final class HttpCodeRunner implements CodeRunner
{
    public function __construct(
        private readonly HttpFactory $http,
        private readonly string $baseUrl,
        private readonly int $timeoutSeconds,
    ) {}

    public function run(string $phpProgram): CodeRunResult
    {
        return $this->send('/run', ['code' => $phpProgram]);
    }

    public function lint(string $phpCode): CodeRunResult
    {
        return $this->send('/lint', ['code' => $phpCode]);
    }

    public function runTests(string $solutionCode, string $testCode): CodeRunResult
    {
        return $this->send('/test', ['solution' => $solutionCode, 'tests' => $testCode]);
    }

    /**
     * @param  array<string, string>  $payload
     */
    private function send(string $route, array $payload): CodeRunResult
    {
        try {
            $response = $this->http->timeout($this->timeoutSeconds)->post(rtrim($this->baseUrl, '/').$route, $payload);
        } catch (ConnectionException $exception) {
            throw CodeRunnerUnavailableException::unreachable($exception);
        }

        if (! $response->successful()) {
            throw CodeRunnerUnavailableException::refused($response->status(), (string) ($response->json('error') ?? $response->body()));
        }

        return new CodeRunResult(
            (string) $response->json('stdout'),
            (string) $response->json('stderr'),
            (int) $response->json('exit_code'),
            timedOut: (bool) $response->json('timed_out'),
        );
    }
}
