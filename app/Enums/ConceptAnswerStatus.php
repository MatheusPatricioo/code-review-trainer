<?php

declare(strict_types=1);

namespace App\Enums;

enum ConceptAnswerStatus: string
{
    case AwaitingWhyAnswer = 'awaiting_why_answer';
    case Evaluating = 'evaluating';
    case Evaluated = 'evaluated';
    case Failed = 'failed';
}
