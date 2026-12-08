<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\Severity;

/**
 * A comment I leave on a line, or a range of lines, of one file of the pull request.
 */
final readonly class SubmittedComment
{
    public function __construct(
        public string $file,
        public LineRange $lines,
        public Severity $severity,
        public string $body,
        public ?string $suggestedFix,
    ) {}

    public function hasSuggestedFix(): bool
    {
        return $this->suggestedFix !== null && trim($this->suggestedFix) !== '';
    }
}
