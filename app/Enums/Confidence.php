<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * How sure I was of my verdict, declared with it (feature 13). A mistake made while sure is the one to fix first.
 */
enum Confidence: string
{
    case Sure = 'sure';
    case Think = 'think';
    case Guessed = 'guessed';

    public function label(): string
    {
        return match ($this) {
            self::Sure => 'Tenho certeza',
            self::Think => 'Acho',
            self::Guessed => 'Chutei',
        };
    }
}
