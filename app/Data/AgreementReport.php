<?php

declare(strict_types=1);

namespace App\Data;

final readonly class AgreementReport
{
    /**
     * @param  array<string, AgreementRate>  $byLevel
     * @param  array<string, AgreementRate>  $byDomain
     */
    public function __construct(
        public AgreementRate $overall,
        public array $byLevel,
        public array $byDomain,
    ) {}

    public function isBelow(float $threshold): bool
    {
        return $this->overall->rate !== null && $this->overall->rate < $threshold;
    }
}
