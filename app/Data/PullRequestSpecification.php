<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\Level;
use App\Enums\Track;

/**
 * What to generate, decided in PHP before asking the LLM (including whether the pull request has problems).
 */
final readonly class PullRequestSpecification
{
    public function __construct(
        public Track $track,
        public Level $level,
        public PullRequestTopic $topic,
        // 1 to 5, inside the level.
        public int $difficulty,
        public bool $withIssues,
    ) {}

    public static function for(PullRequestTarget $target, bool $withIssues): self
    {
        return new self($target->track, $target->level, $target->topic, $target->difficulty, $withIssues);
    }
}
