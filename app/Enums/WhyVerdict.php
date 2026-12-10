<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * How the validator judged my answer to the "why" question of a concept challenge. The score is set here, in PHP.
 */
enum WhyVerdict: string
{
    case Correct = 'correct';
    case Partial = 'partial';
    case Wrong = 'wrong';

    public function score(): float
    {
        return match ($this) {
            self::Correct => 10.0,
            self::Partial => 5.0,
            self::Wrong => 0.0,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Correct => 'Correta',
            self::Partial => 'Parcial',
            self::Wrong => 'Errada',
        };
    }
}
