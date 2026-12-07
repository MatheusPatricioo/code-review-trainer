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
}
