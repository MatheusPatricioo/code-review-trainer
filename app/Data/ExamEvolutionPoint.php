<?php

declare(strict_types=1);

namespace App\Data;

/**
 * One finished exam in the evolution: its core score and the change from the exam before (null for the first).
 */
final readonly class ExamEvolutionPoint
{
    public function __construct(
        public float $coreScore,
        public ?float $change,
    ) {}
}
