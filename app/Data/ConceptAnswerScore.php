<?php

declare(strict_types=1);

namespace App\Data;

/**
 * The scores of a concept challenge answer, from 0 to 10, calculated in PHP.
 */
final readonly class ConceptAnswerScore
{
    public function __construct(
        public float $answerScore,
        public float $whyScore,
        public float $finalScore,
        public bool $passed,
    ) {}
}
