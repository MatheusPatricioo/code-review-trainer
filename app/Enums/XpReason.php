<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Why the XP changed (spec, section 8.8).
 */
enum XpReason: string
{
    case ReviewPassed = 'review_passed';
    case ReviewNeutral = 'review_neutral';
    case ReviewFailed = 'review_failed';
    case ExerciseSolved = 'exercise_solved';
    case LessonMastered = 'lesson_mastered';
    case LevelExamPassed = 'level_exam_passed';

    public function label(): string
    {
        return match ($this) {
            self::ReviewPassed => 'Review aprovado',
            self::ReviewNeutral => 'Review no meio do caminho',
            self::ReviewFailed => 'Review reprovado',
            self::ExerciseSolved => 'Exercício resolvido',
            self::LessonMastered => 'Tópico dominado',
            self::LevelExamPassed => 'Prova de nível aprovada',
        };
    }
}
