<?php

declare(strict_types=1);

namespace App\Data;

/**
 * The filters of "Meus erros": domain, topic and whether the mistake was overcome. Null means any.
 */
final readonly class MistakeSummaryFilter
{
    public function __construct(
        public ?string $domain = null,
        public ?string $topic = null,
        public ?bool $overcome = null,
    ) {}
}
