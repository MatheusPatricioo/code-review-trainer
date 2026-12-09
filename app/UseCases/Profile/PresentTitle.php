<?php

declare(strict_types=1);

namespace App\UseCases\Profile;

use App\Data\TitleStatus;
use App\Repositories\UserProfileRepository;
use App\Services\Profile\TitleResolver;

/**
 * The title shown next to my name (spec, section 8.7). Moving up a title shows the animation once: the last title I saw in each track is kept.
 */
final class PresentTitle
{
    public function __construct(
        private readonly UserProfileRepository $profiles,
        private readonly FindTrackPosition $findTrackPosition,
        private readonly TitleResolver $titleResolver,
    ) {}

    public function execute(): TitleStatus
    {
        $profile = $this->profiles->current();
        $position = $this->findTrackPosition->execute();
        $title = $this->titleResolver->resolve($position->level, $position->difficulty, $profile->theme);
        $track = $title->position->track();
        $rank = $title->position->rank();
        $lastSeenRank = $profile->lastSeenTitleRank($track);
        $justMovedUp = $lastSeenRank !== null && $rank > $lastSeenRank;

        if ($lastSeenRank !== $rank) {
            $this->profiles->markTitleSeen($profile, $track, $rank);
        }

        return new TitleStatus(
            theme: $profile->theme,
            current: $title,
            next: $this->titleResolver->next($title, $profile->theme),
            justMovedUp: $justMovedUp,
            colors: config("themes.themes.{$profile->theme->value}.colors"),
        );
    }
}
