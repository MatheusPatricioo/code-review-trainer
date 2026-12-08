<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\Level;
use App\Enums\Track;

/**
 * The kind of pull request asked for: track, level, topic and difficulty (1 to 5, inside the level).
 */
final readonly class PullRequestTarget
{
    public function __construct(
        public Track $track,
        public Level $level,
        public PullRequestTopic $topic,
        public int $difficulty,
    ) {}
}
