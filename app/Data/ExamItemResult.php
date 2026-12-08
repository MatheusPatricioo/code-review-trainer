<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\ExamPart;

/**
 * The evaluated review of one pull request of the level exam.
 */
final readonly class ExamItemResult
{
    public function __construct(
        public ExamPart $part,
        public PullRequestTopic $topic,
        public float $score,
        public bool $passed,
    ) {}
}
