<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\Severity;

final readonly class AnswerKeyIssue
{
    public function __construct(
        public string $id,
        public string $file,
        public LineRange $lines,
        public Severity $severity,
        public string $title,
        public string $explanation,
        public string $fix,
    ) {}
}
