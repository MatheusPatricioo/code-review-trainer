<?php

declare(strict_types=1);

namespace App\Data;

final readonly class LlmResponse
{
    public function __construct(
        public string $content,
        public string $provider,
        public string $model,
        // True when the configured remote provider failed and the local model answered instead.
        public bool $usedFallback = false,
    ) {}
}
