<?php

declare(strict_types=1);

namespace App\Data;

/**
 * How I am doing on one topic, as the weak topics ranking sees it.
 */
final readonly class TopicStanding
{
    public function __construct(
        public string $domain,
        public string $topic,
        public int $correctCount,
        public int $wrongCount,
        public float $averageScore,
    ) {}

    public function reviewCount(): int
    {
        return $this->correctCount + $this->wrongCount;
    }
}
