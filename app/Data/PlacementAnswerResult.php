<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\Level;

/**
 * One evaluated placement answer, as the result builder sees it.
 */
final readonly class PlacementAnswerResult
{
    public function __construct(
        public int $round,
        public Level $level,
        public string $domain,
        public bool $isCorrect,
    ) {}
}
