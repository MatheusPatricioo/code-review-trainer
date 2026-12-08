<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Data\LlmModel;
use App\Enums\LlmTask;

final class SameModelValidationException extends LlmConfigurationException
{
    public static function for(LlmTask $checkingTask, LlmTask $checkedTask, LlmModel $model): self
    {
        return new self(sprintf(
            'The task "%s" checks "%s" but both use %s / %s. Whoever writes never checks: configure another provider or model in config/llm.php.',
            $checkingTask->value,
            $checkedTask->value,
            $model->provider,
            $model->model,
        ));
    }
}
