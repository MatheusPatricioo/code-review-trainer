<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

final class ReadingExerciseAlreadyAnsweredException extends RuntimeException
{
    public static function for(int $exerciseId): self
    {
        return new self("The reading exercise {$exerciseId} was already answered.");
    }
}
