<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;
use Throwable;

final class UninstrumentableCodeException extends RuntimeException
{
    public static function becauseItDoesNotParse(Throwable $previous): self
    {
        return new self('The code could not be traced because it does not parse: '.$previous->getMessage(), previous: $previous);
    }
}
