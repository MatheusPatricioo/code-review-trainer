<?php

declare(strict_types=1);

namespace App\Data;

final readonly class RealBugClassification
{
    public function __construct(
        public string $patternSummary,
        public string $domain,
        public string $topic,
    ) {}
}
