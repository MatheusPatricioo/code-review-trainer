<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

final class InvalidProgramOutputException extends RuntimeException
{
    public static function from(string $output): self
    {
        return new self(sprintf('The program did not print the expected result. Output: %s', mb_substr($output, 0, 500)));
    }
}
