<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Enums\LlmTask;
use RuntimeException;

final class InvalidLlmResponseException extends RuntimeException
{
    public static function afterRetry(LlmTask $task, string $problem): self
    {
        return new self(sprintf(
            'The LLM answered task "%s" with invalid JSON twice. Last problem: %s',
            $task->value,
            $problem,
        ));
    }
}
