<?php

declare(strict_types=1);

namespace App\Data;

use Carbon\CarbonImmutable;

/**
 * How I am doing on one topic, as the weak topics ranking and the topic priorities see it.
 */
final readonly class TopicStanding
{
    public function __construct(
        public string $domain,
        public string $topic,
        public int $correctCount,
        public int $wrongCount,
        public float $averageScore,
        public ?CarbonImmutable $nextReviewAt = null,
    ) {}

    public function reviewCount(): int
    {
        return $this->correctCount + $this->wrongCount;
    }
}
