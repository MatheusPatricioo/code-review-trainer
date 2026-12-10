<?php

declare(strict_types=1);

namespace App\Data;

/**
 * One evaluated review for the checklist: the domain of its pull request and whether the review passed.
 */
final readonly class DomainOutcome
{
    public function __construct(
        public string $domain,
        public bool $passed,
    ) {}
}
