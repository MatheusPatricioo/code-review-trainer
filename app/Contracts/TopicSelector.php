<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Data\PullRequestTopic;
use App\Enums\Level;
use App\Enums\Track;

/**
 * Chooses the topic of the next pull request to generate (spec, section 5.3): due reviews and weak points first, with variety.
 */
interface TopicSelector
{
    /**
     * @param  list<string>  $domains  only these domains (empty: any)
     */
    public function select(Track $track, Level $level, array $domains = []): PullRequestTopic;
}
