<?php

declare(strict_types=1);

namespace App\Data;

final readonly class DomainPerformance
{
    public function __construct(
        public string $domain,
        public int $reviewCount,
        public float $averageScore,
        public float $passRate,
    ) {}
}
