<?php

declare(strict_types=1);

namespace App\Data;

final readonly class ReadingExamGrade
{
    /**
     * @param  list<string>  $failedConstructs
     */
    public function __construct(
        public float $totalAccuracy,
        public float $adaptiveAccuracy,
        public bool $passed,
        public array $failedConstructs,
    ) {}
}
