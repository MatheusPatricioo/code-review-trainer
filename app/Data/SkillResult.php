<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\Track;
use Carbon\CarbonImmutable;

/**
 * One result that feeds the skill profile, from 0 to 100: a review (final score × 10) or a reading answer.
 * A reading answer has no domain: it counts for the fundamentals area.
 */
final readonly class SkillResult
{
    public function __construct(
        public Track $track,
        public ?string $domain,
        public float $score,
        public CarbonImmutable $at,
        public bool $fromLevelExam = false,
    ) {}

    public static function reading(float $score, CarbonImmutable $at, bool $fromLevelExam = false): self
    {
        return new self(Track::Main, null, $score, $at, $fromLevelExam);
    }
}
