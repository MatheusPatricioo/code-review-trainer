<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * When the level exam can be taken (spec, sections 4.3 and 8.3).
 */
enum ExamAvailability: string
{
    // A failed exam left reinforcement lessons not mastered yet.
    case Locked = 'locked';
    // The minimum number of reviews in the level is done.
    case Unlocked = 'unlocked';
    // High scores in the first reviews of the level brought the exam forward.
    case UnlockedEarly = 'unlocked_early';
    // Not unlocked yet, but I may ask for the early exam at any time.
    case EarlyRequestOnly = 'early_request_only';

    public function isUnlocked(): bool
    {
        return $this === self::Unlocked || $this === self::UnlockedEarly;
    }
}
