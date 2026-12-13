<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\ExerciseFormat;

/**
 * Feature 12: how the scaffolding fades over time, for the evolution dashboard.
 */
final readonly class ExerciseFormatStatistics
{
    /**
     * @param  list<array{format: ExerciseFormat, count: int, rightRate: float}>  $byFormat  formats with exercises, easiest first
     * @param  list<array{format: ExerciseFormat, right: bool}>  $timeline  the last exercises, oldest first
     */
    public function __construct(
        public array $byFormat,
        public array $timeline,
    ) {}
}
