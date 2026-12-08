<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Data\SkillProfile;
use App\Enums\SnapshotOrigin;
use App\Models\SkillProfileSnapshot;
use Carbon\CarbonImmutable;

final class SkillProfileSnapshotRepository
{
    public function create(SnapshotOrigin $origin, SkillProfile $profile): SkillProfileSnapshot
    {
        return SkillProfileSnapshot::query()->create(['origin' => $origin, 'values' => $profile->values]);
    }

    /**
     * The latest snapshot taken until the moment, or null when there is none that old.
     */
    public function latestUntil(CarbonImmutable $moment): ?SkillProfileSnapshot
    {
        return SkillProfileSnapshot::query()
            ->where('created_at', '<=', $moment)
            ->latest('created_at')
            ->latest('id')
            ->first();
    }

    public function oldest(): ?SkillProfileSnapshot
    {
        return SkillProfileSnapshot::query()->oldest('created_at')->oldest('id')->first();
    }

    public function latestPlacement(): ?SkillProfileSnapshot
    {
        return SkillProfileSnapshot::query()
            ->where('origin', SnapshotOrigin::Placement)
            ->latest('created_at')
            ->latest('id')
            ->first();
    }
}
