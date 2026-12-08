<?php

declare(strict_types=1);

namespace App\Data;

final readonly class AnswerKeyAuditComparison
{
    /**
     * @param  list<array{type: string, original: mixed, audit: mixed}>  $divergences
     */
    public function __construct(
        public bool $agreed,
        public array $divergences,
    ) {}
}
