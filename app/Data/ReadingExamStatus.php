<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\ExamAvailability;

/**
 * Whether the reading exam can be taken; while locked, how many more right answers each failed construct needs.
 */
final readonly class ReadingExamStatus
{
    /**
     * @param  array<string, int>  $pendingConstructs
     */
    public function __construct(
        public ExamAvailability $availability,
        public array $pendingConstructs,
    ) {}
}
