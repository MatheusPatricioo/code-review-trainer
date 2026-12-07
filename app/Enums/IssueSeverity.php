<?php

declare(strict_types=1);

namespace App\Enums;

enum IssueSeverity: string
{
    case Blocker = 'blocker';
    case Major = 'major';
    case Minor = 'minor';

    /**
     * Blocker and major issues must be in the answer key; minor ones may be left out.
     */
    public function isRelevant(): bool
    {
        return $this !== self::Minor;
    }
}
