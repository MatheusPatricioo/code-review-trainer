<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

final class MissingPromptVariableException extends RuntimeException
{
    public static function for(string $promptName, string $variableName): self
    {
        return new self(sprintf('Prompt "%s" is missing the variable "%s".', $promptName, $variableName));
    }
}
