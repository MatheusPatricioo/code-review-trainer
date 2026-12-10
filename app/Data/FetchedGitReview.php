<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\ReviewAction;
use Carbon\CarbonImmutable;

final readonly class FetchedGitReview
{
    /**
     * @param  list<FetchedGitReviewComment>  $comments
     */
    public function __construct(
        public ReviewAction $action,
        public string $body,
        public array $comments,
        public CarbonImmutable $submittedAt,
    ) {}
}
