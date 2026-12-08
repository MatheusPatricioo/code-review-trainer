<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\ReviewAction;

/**
 * What I send when I finish a review: the GitHub action, the general comment, the line comments and the time spent.
 */
final readonly class ReviewSubmission
{
    /**
     * @param  list<SubmittedComment>  $comments
     */
    public function __construct(
        public ReviewAction $action,
        public ?string $generalComment,
        public array $comments,
        public int $timeSpentSeconds,
    ) {}
}
