<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

final class PromptNotFoundException extends RuntimeException
{
    public static function at(string $path): self
    {
        return new self(sprintf('Prompt file not found: %s', $path));
    }
}
