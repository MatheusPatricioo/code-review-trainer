<?php

declare(strict_types=1);

namespace App\Data;

final readonly class PublishedGitPullRequest
{
    public function __construct(
        public int $number,
        public string $url,
    ) {}
}
