<?php

declare(strict_types=1);

namespace App\Data;

final readonly class PullRequestTopic
{
    public function __construct(
        public string $domain,
        public string $topic,
    ) {}

    public function isSameAs(self $other): bool
    {
        return $this->domain === $other->domain && $this->topic === $other->topic;
    }
}
