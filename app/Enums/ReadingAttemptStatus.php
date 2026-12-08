<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Short answers are compared in PHP right away; explanations wait for the local model.
 */
enum ReadingAttemptStatus: string
{
    case Evaluating = 'evaluating';
    case Evaluated = 'evaluated';
    case EvaluationFailed = 'evaluation_failed';
}
