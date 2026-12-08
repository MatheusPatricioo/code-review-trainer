<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Where the correction of my last answer to a teaching exercise stands.
 */
enum ExerciseAnswerStatus: string
{
    case Evaluating = 'evaluating';
    case Evaluated = 'evaluated';
    case EvaluationFailed = 'evaluation_failed';
}
