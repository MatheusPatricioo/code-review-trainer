<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Why a level changed (spec 9.2). Placement comes with feature 8.
 */
enum LevelChangeReason: string
{
    case Promotion = 'promotion';
    case Demotion = 'demotion';
    case Placement = 'placement';
    // I picked the level myself in the settings.
    case Manual = 'manual';

    public function label(): string
    {
        return match ($this) {
            self::Promotion => 'promoção',
            self::Demotion => 'rebaixamento',
            self::Placement => 'nivelamento',
            self::Manual => 'escolha manual',
        };
    }
}
