<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Visual themes (spec, section 8.7). Their titles and colors are in config/themes.php.
 */
enum Theme: string
{
    case Neutral = 'neutral';
    case Rpg = 'rpg';
    case Matrix = 'matrix';

    public function label(): string
    {
        return (string) config("themes.themes.{$this->value}.label");
    }
}
