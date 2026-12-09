<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Spec, section 8.3: the fixed core (all domains, fixed difficulty, used to compare attempts) and the adaptive part (my weakest topics).
 */
enum ExamPart: string
{
    case Core = 'core';
    case Adaptive = 'adaptive';

    public function label(): string
    {
        return match ($this) {
            self::Core => 'Núcleo',
            self::Adaptive => 'Adaptativa',
        };
    }
}
