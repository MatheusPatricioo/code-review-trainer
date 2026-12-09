<?php

declare(strict_types=1);

namespace App\Data;

/**
 * What the independent validator said about a generated concept challenge.
 */
final readonly class ChallengeVerdict
{
    public function __construct(
        public bool $approved,
        public string $problems,
        public string $validatedBy,
    ) {}
}
