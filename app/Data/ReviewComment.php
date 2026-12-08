<?php

declare(strict_types=1);

namespace App\Data;

/**
 * A comment I leave on one line of one file of the pull request.
 */
final readonly class ReviewComment
{
    public function __construct(
        public string $file,
        public int $line,
        public string $body,
    ) {}
}
