<?php

declare(strict_types=1);

namespace App\Http\Presenters\Profile;

use App\Data\Title;
use App\Enums\Theme;
use App\Repositories\UserProfileRepository;
use App\UseCases\Profile\FindTrackPosition;
use App\UseCases\Profile\FindXpBar;
use App\UseCases\Profile\PresentTitle;

/**
 * Me as the header of every page shows me: name, avatar, title, theme and XP bar (spec, sections 8.7 and 8.8).
 * Presenting the title marks it as seen, so a page should read the title from here, not call PresentTitle again.
 */
final class PlayerPresenter
{
    public function __construct(
        private readonly UserProfileRepository $profiles,
        private readonly FindTrackPosition $findTrackPosition,
        private readonly PresentTitle $presentTitle,
        private readonly FindXpBar $findXpBar,
    ) {}

    /**
     * @return array{name: string, avatarUrl: string|null, profileUrl: string, track: string, level: string, difficulty: int, theme: string, themes: list<array{value: string, label: string}>, themeUrl: string, title: array{name: string, position: string}, nextTitle: array{name: string, position: string}|null, justMovedUp: bool, colors: array{primary: string, accent: string, border: string, bar: string}, xp: array{balance: int, size: int, percent: int, full: bool}}
     */
    public function present(): array
    {
        $profile = $this->profiles->current();
        $position = $this->findTrackPosition->execute();
        $title = $this->presentTitle->execute();
        $xpBar = $this->findXpBar->execute();

        return [
            'name' => $profile->display_name,
            'avatarUrl' => $profile->avatar_path === null ? null : route('profile.avatar'),
            'profileUrl' => route('profile.show'),
            'track' => $position->level->track()->value,
            'level' => $position->level->label(),
            'difficulty' => $position->difficulty,
            'theme' => $title->theme->value,
            // The "Tema" picker of the top bar.
            'themes' => array_map(fn (Theme $theme): array => ['value' => $theme->value, 'label' => $theme->label()], Theme::cases()),
            'themeUrl' => route('profile.theme'),
            'title' => $this->title($title->current),
            'nextTitle' => $title->next === null ? null : $this->title($title->next),
            'justMovedUp' => $title->justMovedUp,
            'colors' => $title->colors,
            'xp' => [
                'balance' => $xpBar->balance,
                'size' => $xpBar->size,
                'percent' => $xpBar->percent(),
                'full' => $xpBar->isFull(),
            ],
        ];
    }

    /**
     * @return array{name: string, position: string}
     */
    private function title(Title $title): array
    {
        return ['name' => $title->name, 'position' => $title->position->value];
    }
}
