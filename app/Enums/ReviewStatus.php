<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Submitted review → concept question answered → evaluated in a job.
 */
enum ReviewStatus: string
{
    case AwaitingConceptAnswer = 'awaiting_concept_answer';
    case Evaluating = 'evaluating';
    case Evaluated = 'evaluated';
    case EvaluationFailed = 'evaluation_failed';
}
