<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\IssueSeverity;

final readonly class AnswerKeyIssue
{
    public function __construct(
        public LineRange $lines,
        public IssueSeverity $severity,
        public string $title,
        public string $explanation,
        public string $suggestedFix,
    ) {}
}
