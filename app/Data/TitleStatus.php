<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\Theme;

/**
 * My current title in my theme, the next one and whether I just moved up (for the animation).
 */
final readonly class TitleStatus
{
    /**
     * @param  array{primary: string, accent: string, border: string, bar: string}  $colors
     */
    public function __construct(
        public Theme $theme,
        public Title $current,
        public ?Title $next,
        public bool $justMovedUp,
        public array $colors,
    ) {}

    public function isRpg(): bool
    {
        return $this->theme === Theme::Rpg;
    }
}
