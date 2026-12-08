<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;
use Throwable;

class CodeRunnerUnavailableException extends RuntimeException
{
    public static function unreachable(Throwable $previous): self
    {
        return new self('The code-runner could not be reached: '.$previous->getMessage(), previous: $previous);
    }

    public static function refused(int $status, string $reason): self
    {
        return new self("The code-runner refused the request (HTTP {$status}): {$reason}");
    }
}
