<?php

declare(strict_types=1);

namespace CodeRunner;

final readonly class RunResult
{
    public function __construct(
        public string $stdout,
        public string $stderr,
        public int $exitCode,
        public bool $timedOut,
        public bool $outputTruncated,
        public int $durationMilliseconds,
    ) {}

    /**
     * @return array{stdout: string, stderr: string, exit_code: int, timed_out: bool, output_truncated: bool, duration_ms: int}
     */
    public function toArray(): array
    {
        return [
            'stdout' => $this->stdout,
            'stderr' => $this->stderr,
            'exit_code' => $this->exitCode,
            'timed_out' => $this->timedOut,
            'output_truncated' => $this->outputTruncated,
            'duration_ms' => $this->durationMilliseconds,
        ];
    }
}
