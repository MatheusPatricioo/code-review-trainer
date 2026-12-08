<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * A lesson stays in progress until I master the topic: exercises plus the final pull request approved.
 */
enum LessonStatus: string
{
    case InProgress = 'in_progress';
    case Mastered = 'mastered';
}
