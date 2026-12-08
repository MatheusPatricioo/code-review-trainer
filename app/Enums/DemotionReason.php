<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Why the level should go down (spec, section 8.4; feature 7 decisions).
 */
enum DemotionReason: string
{
    case LowAverage = 'low_average';
    case RepeatedLessonFailure = 'repeated_lesson_failure';
    case NoProgress = 'no_progress';

    public function label(): string
    {
        return match ($this) {
            self::LowAverage => 'Média baixa nos últimos PRs do nível',
            self::RepeatedLessonFailure => 'Reprovação seguida no Modo Ensino do mesmo tópico',
            self::NoProgress => 'Muitos PRs no nível sem melhora na média',
        };
    }
}
