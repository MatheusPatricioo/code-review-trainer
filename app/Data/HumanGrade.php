<?php

declare(strict_types=1);

namespace App\Data;

final readonly class HumanGrade
{
    public function __construct(
        public int $reviewId,
        public float $score,
    ) {}
}
