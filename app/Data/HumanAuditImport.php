<?php

declare(strict_types=1);

namespace App\Data;

final readonly class HumanAuditImport
{
    /**
     * @param  list<HumanGrade>  $grades
     * @param  list<int>  $skippedReviewIds  blocks without a valid grade from 0 to 10
     */
    public function __construct(
        public array $grades,
        public array $skippedReviewIds,
    ) {}
}
