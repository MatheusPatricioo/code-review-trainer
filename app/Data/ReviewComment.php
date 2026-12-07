<?php

declare(strict_types=1);

namespace App\Data;

final readonly class ReviewComment
{
    public function __construct(
        public int $line,
        public string $body,
    ) {}
}
