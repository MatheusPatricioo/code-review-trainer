<?php

declare(strict_types=1);

namespace App\Data;

final readonly class ReadingStatistics
{
    /**
     * @param  array<string, float>  $accuracyByType  exercise type => share of right answers (0 to 1)
     * @param  array<string, float>  $accuracyByConstruct  construct => share of right answers (0 to 1)
     */
    public function __construct(
        public array $accuracyByType,
        public array $accuracyByConstruct,
        public ?int $averageDurationSeconds,
    ) {}
}
