<?php

declare(strict_types=1);

namespace App\Data;

/**
 * The limits of the promotion and demotion criteria (spec, section 8.4), from config/training.php.
 */
final readonly class LevelCriteria
{
    public function __construct(
        public int $promotionWindow,
        public float $promotionMinAverage,
        public float $promotionMinDomainAverage,
        public float $promotionMaxFalsePositiveRate,
        public int $demotionWindow,
        public float $demotionMaxAverage,
        public int $demotionFailedLessonRounds,
        public int $stagnationReviews,
    ) {}
}
