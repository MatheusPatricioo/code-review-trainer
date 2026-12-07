<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

class LlmConfigurationException extends RuntimeException
{
    public static function missingRole(string $role): self
    {
        return new self(sprintf('No provider and model configured for the LLM role "%s" in config/llm.php.', $role));
    }
}
