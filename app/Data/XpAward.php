<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\XpReason;

/**
 * How much XP a result gives (positive), takes (negative) or leaves as it is (zero), and why.
 * The bonus is the part of the amount that came from a bonus (e.g. approving a clean pull request).
 */
final readonly class XpAward
{
    public function __construct(
        public int $amount,
        public XpReason $reason,
        public int $bonus = 0,
    ) {}
}
