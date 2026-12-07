<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

final class ExerciseGenerationFailedException extends RuntimeException
{
    public static function afterAttempts(string $exerciseType, int $attempts, string $lastProblem): self
    {
        return new self(sprintf(
            'Could not generate a valid %s after %d attempts. Last problem: %s',
            $exerciseType,
            $attempts,
            $lastProblem,
        ));
    }
}
