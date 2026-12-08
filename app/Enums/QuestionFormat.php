<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Formats of a placement question (spec 4.4): a code excerpt to review, a "why" question, a short scenario,
 * and, below dev_1, reading code (what does it return).
 */
enum QuestionFormat: string
{
    case CodeReview = 'code_review';
    case Why = 'why';
    case Scenario = 'scenario';
    case CodeReading = 'code_reading';
}
