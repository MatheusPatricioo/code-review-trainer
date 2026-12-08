<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Where a placement question comes from (spec 4.4): a technology I declared, or the fixed fundamentals everyone answers.
 */
enum QuestionOrigin: string
{
    case Resume = 'resume';
    case Fundamentals = 'fundamentals';
}
