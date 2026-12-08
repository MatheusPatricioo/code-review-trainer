<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\ExamAvailability;

/**
 * Whether the level exam of my current level can be taken, and how many reviews are missing for the normal unlock.
 */
final readonly class ExamStatus
{
    public function __construct(
        public ExamAvailability $availability,
        public int $reviewsMissing,
    ) {}
}
