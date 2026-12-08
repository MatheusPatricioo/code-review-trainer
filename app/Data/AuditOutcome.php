<?php

declare(strict_types=1);

namespace App\Data;

/**
 * One audit, as the agreement rate sees it.
 */
final readonly class AuditOutcome
{
    public function __construct(
        public string $level,
        public string $domain,
        public bool $agreed,
    ) {}
}
