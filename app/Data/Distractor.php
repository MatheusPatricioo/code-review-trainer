<?php

declare(strict_types=1);

namespace App\Data;

/**
 * Code that looks suspicious but is correct: pointing it out is a false positive.
 */
final readonly class Distractor
{
    public function __construct(
        public string $file,
        public LineRange $lines,
        public string $whyItIsCorrect,
    ) {}
}
