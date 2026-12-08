<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Ready: passed the code-runner check and the independent validator. Rejected: discarded, kept with the reason.
 */
enum ExerciseStatus: string
{
    case Ready = 'ready';
    case Rejected = 'rejected';
}
