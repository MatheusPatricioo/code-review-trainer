<?php

declare(strict_types=1);

namespace App\Data;

/**
 * The "why" question asked after the review (spec, section 3, item 3).
 */
final readonly class ConceptQuestion
{
    public function __construct(
        public string $question,
        public string $expectedAnswer,
    ) {}
}
