<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * The seniority the resume declares (spec, section 4.4), and the level the placement questions start at.
 */
enum DeclaredLevel: string
{
    case Junior = 'junior';
    case Mid = 'mid';
    case Senior = 'senior';

    public function indicatedLevel(): Level
    {
        return match ($this) {
            self::Junior => Level::Dev1,
            self::Mid => Level::Dev2,
            self::Senior => Level::Dev3,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Junior => 'Júnior',
            self::Mid => 'Pleno',
            self::Senior => 'Sênior',
        };
    }
}
