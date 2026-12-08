<?php

declare(strict_types=1);

namespace App\Data;

/**
 * A call of an explanation exercise and the value it really returned in the code-runner.
 */
final readonly class SampleRun
{
    public function __construct(
        public string $call,
        public string $result,
    ) {}

    /**
     * @return array{call: string, result: string}
     */
    public function toArray(): array
    {
        return ['call' => $this->call, 'result' => $this->result];
    }
}
