<?php

declare(strict_types=1);

namespace Tests\Fakes;

use App\Contracts\CodeRunner;
use App\Data\CodeRunResult;
use Closure;
use RuntimeException;
use Throwable;

/**
 * Returns pre-programmed results (or failures) in order and keeps every program it received.
 */
final class FakeCodeRunner implements CodeRunner
{
    /** @var list<CodeRunResult|Throwable|Closure(string): CodeRunResult> */
    private array $queuedResults = [];

    /** @var list<string> */
    private array $receivedPrograms = [];

    public function queueOutput(string $output): self
    {
        return $this->queueResult(new CodeRunResult($output, '', 0, timedOut: false));
    }

    public function queueError(string $errorOutput, int $exitCode = 255): self
    {
        return $this->queueResult(new CodeRunResult('', $errorOutput, $exitCode, timedOut: false));
    }

    public function queueTimeout(): self
    {
        return $this->queueResult(new CodeRunResult('', 'Time limit exceeded.', 137, timedOut: true));
    }

    public function queueFailure(Throwable $failure): self
    {
        $this->queuedResults[] = $failure;

        return $this;
    }

    /**
     * Builds the result from the program it receives (for example, to echo back a random marker).
     *
     * @param  Closure(string): CodeRunResult  $respond
     */
    public function queueResponder(Closure $respond): self
    {
        $this->queuedResults[] = $respond;

        return $this;
    }

    public function queueResult(CodeRunResult $result): self
    {
        $this->queuedResults[] = $result;

        return $this;
    }

    public function run(string $phpProgram): CodeRunResult
    {
        return $this->next($phpProgram);
    }

    public function lint(string $phpCode): CodeRunResult
    {
        return $this->next($phpCode);
    }

    public function runTests(string $solutionCode, string $testCode): CodeRunResult
    {
        return $this->next($solutionCode."\n".$testCode);
    }

    /**
     * @return list<string>
     */
    public function receivedPrograms(): array
    {
        return $this->receivedPrograms;
    }

    private function next(string $program): CodeRunResult
    {
        $this->receivedPrograms[] = $program;

        if ($this->queuedResults === []) {
            throw new RuntimeException('FakeCodeRunner has no queued result left.');
        }

        $next = array_shift($this->queuedResults);

        if ($next instanceof Throwable) {
            throw $next;
        }

        return $next instanceof Closure ? $next($program) : $next;
    }
}
