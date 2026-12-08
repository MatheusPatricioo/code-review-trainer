<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Enums\LlmTask;
use RuntimeException;

class LlmConfigurationException extends RuntimeException
{
    public static function missingTask(LlmTask $task): self
    {
        return new self(sprintf('No provider configured for the LLM task "%s" in config/llm.php.', $task->value));
    }

    public static function unknownProvider(string $provider): self
    {
        return new self(sprintf('The LLM provider "%s" is not listed under "providers" in config/llm.php.', $provider));
    }

    public static function missingModel(string $provider): self
    {
        return new self(sprintf('No model configured for the LLM provider "%s" (set it in .env, see config/llm.php).', $provider));
    }
}
