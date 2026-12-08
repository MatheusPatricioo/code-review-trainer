<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\Level;
use App\Enums\Track;
use Carbon\CarbonImmutable;

/**
 * The dashboard filters (spec, section 8.1): track, level, domain and period (the last days, or everything).
 */
final readonly class DashboardFilter
{
    public const array PERIODS_IN_DAYS = [7, 30, 90];

    public function __construct(
        public Track $track = Track::Main,
        public ?Level $level = null,
        public ?string $domain = null,
        public ?int $periodInDays = null,
    ) {}

    public function since(CarbonImmutable $now): ?CarbonImmutable
    {
        return $this->periodInDays === null ? null : $now->subDays($this->periodInDays);
    }

    /**
     * Reading exercises have no track, domain or pull request level: they only show when nothing excludes the reading level.
     */
    public function includesReading(): bool
    {
        return $this->track === Track::Main && $this->domain === null && ($this->level === null || $this->level === Level::Reading);
    }
}
