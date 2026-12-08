<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\ExamPart;

final readonly class ReadingExamItemResult
{
    public function __construct(
        public ExamPart $part,
        public string $construct,
        public bool $isCorrect,
    ) {}
}
