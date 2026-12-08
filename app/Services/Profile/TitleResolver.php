<?php

declare(strict_types=1);

namespace App\Services\Profile;

use App\Data\Title;
use App\Enums\Level;
use App\Enums\Theme;
use App\Enums\TitlePosition;

/**
 * Level + difficulty → title (spec, section 8.7). The names come from config/themes.php.
 */
final class TitleResolver
{
    /**
     * @param  array<string, array{titles: array<string, array{name: string, icon: string|null}>}>  $themes
     */
    public function __construct(
        private readonly array $themes,
        private readonly int $lateFromDifficulty,
    ) {}

    public function resolve(Level $level, int $difficulty, Theme $theme): Title
    {
        return $this->titleAt(TitlePosition::of($level, $difficulty, $this->lateFromDifficulty), $theme);
    }

    /**
     * The title after this one, or null at the top.
     */
    public function next(Title $title, Theme $theme): ?Title
    {
        $next = $title->position->next();

        return $next === null ? null : $this->titleAt($next, $theme);
    }

    private function titleAt(TitlePosition $position, Theme $theme): Title
    {
        $title = $this->themes[$theme->value]['titles'][$position->value];

        return new Title($position, $title['name'], $title['icon'] ?? null);
    }
}
