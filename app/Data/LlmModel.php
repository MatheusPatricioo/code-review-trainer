<?php

declare(strict_types=1);

namespace App\Data;

final readonly class LlmModel
{
    public function __construct(
        public string $provider,
        public string $model,
    ) {}

    public function isSameAs(self $other): bool
    {
        return $this->provider === $other->provider && $this->model === $other->model;
    }
}
