<?php

declare(strict_types=1);

namespace App\Data;

final readonly class ReviewTotals
{
    public function __construct(
        public int $reviewCount,
        public ?int $averageTimeSeconds,
    ) {}
}
