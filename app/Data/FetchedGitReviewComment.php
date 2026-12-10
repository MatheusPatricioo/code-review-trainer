<?php

declare(strict_types=1);

namespace App\Data;

/**
 * A line comment of my review, as GitHub or GitLab gives it (lines of the file after the change).
 */
final readonly class FetchedGitReviewComment
{
    public function __construct(
        public string $path,
        public int $lineStart,
        public int $lineEnd,
        public string $body,
    ) {}
}
