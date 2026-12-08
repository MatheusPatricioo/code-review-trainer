<?php

declare(strict_types=1);

namespace App\Data;

/**
 * Share of audits that agreed (0 to 1), null without audits.
 */
final readonly class AgreementRate
{
    public function __construct(
        public ?float $rate,
        public int $count,
    ) {}
}
