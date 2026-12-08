<?php

declare(strict_types=1);

namespace App\UseCases\Profile;

use App\Data\SkillProfile;
use App\Enums\SnapshotOrigin;
use App\Models\SkillProfileSnapshot;
use App\Repositories\SkillProfileSnapshotRepository;
use App\Repositories\SkillResultRepository;
use App\Services\Profile\SkillProfileCalculator;
use Carbon\CarbonImmutable;

/**
 * Saves a picture of the skill profile after a relevant change (spec, section 8.6): an evaluated review or a level exam.
 * The placement snapshot comes with its own values (the placement answers), through saveValues().
 */
final class SaveSkillProfileSnapshot
{
    public function __construct(
        private readonly SkillResultRepository $results,
        private readonly SkillProfileCalculator $calculator,
        private readonly SkillProfileSnapshotRepository $snapshots,
    ) {}

    public function execute(SnapshotOrigin $origin): SkillProfileSnapshot
    {
        return $this->snapshots->create($origin, $this->current());
    }

    public function saveValues(SnapshotOrigin $origin, SkillProfile $profile): SkillProfileSnapshot
    {
        return $this->snapshots->create($origin, $profile);
    }

    public function current(): SkillProfile
    {
        return $this->calculator->calculate($this->results->all(), CarbonImmutable::now());
    }
}
