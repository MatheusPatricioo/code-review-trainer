<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\Confidence;
use App\Enums\ReviewAction;

/**
 * What I send when I finish a review: the GitHub action, the general comment, the line comments, the time spent,
 * the self-explanation (what the code does and why I approve or reject it) and how sure I am (both feature 13).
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
        public ?string $selfExplanation = null,
        public ?Confidence $confidence = null,
    ) {}
}
