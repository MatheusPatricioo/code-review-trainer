<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Data\LlmModel;

final class SameModelValidationException extends LlmConfigurationException
{
    public static function for(LlmModel $model): self
    {
        return new self(sprintf(
            'The validator uses the same provider and model as the generator (%s / %s). Configure a different validator in config/llm.php.',
            $model->provider,
            $model->model,
        ));
    }
}
