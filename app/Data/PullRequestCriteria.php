<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\Level;
use App\Enums\Track;

/**
 * What a reusable pull request must match. Domain, topic and difficulty are optional filters.
 */
final readonly class PullRequestCriteria
{
    public function __construct(
        public Track $track,
        public Level $level,
        public ?string $domain = null,
        public ?string $topic = null,
        public ?int $difficulty = null,
    ) {}
}
