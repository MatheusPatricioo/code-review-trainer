<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * What gave or took XP (spec 9.2).
 */
enum XpSource: string
{
    case Review = 'review';
    case Exercise = 'exercise';
    case Lesson = 'lesson';
    case LevelExam = 'level_exam';
    case ConceptAnswer = 'concept_answer';
}
