<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Data\LlmModel;
use App\Enums\LlmTask;
use RuntimeException;
use Throwable;

final class LlmRequestFailedException extends RuntimeException
{
    public static function for(LlmTask $task, LlmModel $model, Throwable $previous): self
    {
        return new self(
            sprintf(
                'The LLM request for task "%s" failed on %s / %s: %s',
                $task->value,
                $model->provider,
                $model->model,
                $previous->getMessage(),
            ),
            previous: $previous,
        );
    }

    public static function missingApiKey(LlmTask $task, LlmModel $model): self
    {
        return new self(sprintf(
            'The LLM request for task "%s" was not sent: no API key for %s (set %s_API_KEY in .env).',
            $task->value,
            $model->provider,
            strtoupper($model->provider),
        ));
    }
}
