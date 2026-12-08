<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Where the current round of a lesson stands, decided in PHP from its exercises.
 */
enum LessonRoundState: string
{
    // Exercises still being prepared or answered.
    case Practicing = 'practicing';
    case Mastered = 'mastered';
    case NotMastered = 'not_mastered';
}
