<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\LlmTask;

final readonly class LlmRequest
{
    public function __construct(
        public LlmTask $task,
        public string $systemPrompt,
        public string $userPrompt,
        public bool $expectsJson = true,
    ) {}
}
