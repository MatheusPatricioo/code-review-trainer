<?php

declare(strict_types=1);

namespace App\Data;

final readonly class CrossCheckResult
{
    /**
     * @param  list<string>  $problems
     */
    public function __construct(
        public bool $accepted,
        public array $problems,
    ) {}
}
