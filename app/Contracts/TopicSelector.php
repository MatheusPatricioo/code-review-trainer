<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Data\PullRequestTopic;
use App\Enums\Track;

/**
 * Chooses the topic of the next pull request to generate. The simple implementation picks at random
 * with variety; features 6 and 7 replace it to favor weak points (spec, section 5.3).
 */
interface TopicSelector
{
    public function select(Track $track, ?string $domain = null): PullRequestTopic;
}
