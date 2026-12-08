<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\Level;
use App\Enums\Track;

/**
 * Something I did in a track and level, for the profile counters: a review, a level exam, a solved exercise or a mastered topic.
 */
final readonly class ActivityEvent
{
    public function __construct(
        public Track $track,
        public Level $level,
        public bool $passed = true,
    ) {}
}
