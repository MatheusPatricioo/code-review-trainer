<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\ExerciseFormat;

final readonly class ExerciseFormatDecision
{
    public function __construct(
        public ExerciseFormat $format,
        // Why it changed from the last exercise; null when it did not change. Never changed silently.
        public ?string $reason,
        // After 2 wrong in a row: an easier format is offered (one button, optional).
        public bool $offerEasier,
    ) {}
}
