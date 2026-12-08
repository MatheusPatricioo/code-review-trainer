<?php

declare(strict_types=1);

namespace App\Enums;

enum ReadingExerciseStatus: string
{
    case Ready = 'ready';
    // Kept for analysis: the code did not run, timed out, was ambiguous or the description did not hold.
    case Rejected = 'rejected';
}
