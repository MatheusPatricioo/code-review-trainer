<?php

declare(strict_types=1);

namespace App\Data;

final readonly class GradedReview
{
    /**
     * @param  list<GradedComment>  $comments
     */
    public function __construct(
        public array $comments,
        public int $issuesTotal,
        public int $issuesFound,
        public ReviewMetrics $metrics,
    ) {}
}
