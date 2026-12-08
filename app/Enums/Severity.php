<?php

declare(strict_types=1);

namespace App\Enums;

enum Severity: string
{
    case Blocker = 'blocker';
    case Major = 'major';
    case Minor = 'minor';
    case Nit = 'nit';

    /**
     * Blocker and major issues must be in the answer key; minor ones and nits may be left out.
     */
    public function isRelevant(): bool
    {
        return $this === self::Blocker || $this === self::Major;
    }
}
