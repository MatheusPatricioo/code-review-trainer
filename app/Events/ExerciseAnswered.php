<?php

declare(strict_types=1);

namespace App\Events;

use App\Models\Exercise;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * A teaching exercise answer got its final result (right or wrong). Feature 8 (XP) listens to it.
 */
final class ExerciseAnswered
{
    use Dispatchable;

    public function __construct(public readonly Exercise $exercise) {}
}
