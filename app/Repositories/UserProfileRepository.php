<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\Theme;
use App\Enums\Track;
use App\Models\UserProfile;

final class UserProfileRepository
{
    /**
     * The only profile record, created with the defaults the first time.
     */
    public function current(): UserProfile
    {
        $profile = UserProfile::query()->oldest('id')->first();

        if ($profile !== null) {
            return $profile;
        }

        return UserProfile::query()->create([
            'display_name' => (string) config('profile.default_display_name'),
            'avatar_path' => null,
            'theme' => Theme::Neutral,
            'last_seen_title_ranks' => [],
        ]);
    }

    public function update(UserProfile $profile, string $displayName, ?string $avatarPath): void
    {
        $profile->update(['display_name' => $displayName, 'avatar_path' => $avatarPath]);
    }

    public function changeTheme(UserProfile $profile, Theme $theme): void
    {
        $profile->update(['theme' => $theme]);
    }

    public function markTitleSeen(UserProfile $profile, Track $track, int $rank): void
    {
        $profile->update(['last_seen_title_ranks' => [...$profile->last_seen_title_ranks, $track->value => $rank]]);
    }
}
