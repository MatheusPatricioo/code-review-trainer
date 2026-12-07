<?php

declare(strict_types=1);

namespace App\Data;

final readonly class CodeRunResult
{
    public function __construct(
        public string $output,
        public string $errorOutput,
        public int $exitCode,
        public bool $timedOut,
    ) {}

    public function succeeded(): bool
    {
        return $this->exitCode === 0 && ! $this->timedOut;
    }
}
