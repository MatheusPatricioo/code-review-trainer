<?php

declare(strict_types=1);

namespace App\Services\Profile;

use App\Data\SkillProfile;
use App\Data\SkillResult;
use App\Enums\SkillArea;
use App\Enums\Track;
use Carbon\CarbonImmutable;

/**
 * The value of each radar area (spec, section 8.6): a weighted average of the results of its domains, from 0 to 100.
 * A result loses half its weight every "half life" days, and a level exam result weighs more.
 */
final class SkillProfileCalculator
{
    public function __construct(
        private readonly float $halfLifeDays,
        private readonly float $levelExamWeight,
    ) {}

    /**
     * @param  list<SkillResult>  $results
     */
    public function calculate(array $results, CarbonImmutable $asOf): SkillProfile
    {
        $weightedSums = [];
        $weights = [];

        foreach ($results as $result) {
            $area = $this->areaOf($result);

            if ($area === null || $result->at->greaterThan($asOf)) {
                continue;
            }

            $weight = $this->weightOf($result, $asOf);
            $weightedSums[$area->value] = ($weightedSums[$area->value] ?? 0.0) + $result->score * $weight;
            $weights[$area->value] = ($weights[$area->value] ?? 0.0) + $weight;
        }

        $values = [];

        foreach (SkillArea::cases() as $area) {
            $weight = $weights[$area->value] ?? 0.0;
            $values[$area->value] = $weight > 0 ? $this->clamp($weightedSums[$area->value] / $weight) : null;
        }

        return new SkillProfile($values);
    }

    public function areaOf(SkillResult $result): ?SkillArea
    {
        if ($result->track === Track::Ai) {
            return SkillArea::Ai;
        }

        if ($result->domain === null) {
            return SkillArea::Fundamentals;
        }

        foreach (SkillArea::cases() as $area) {
            if (in_array($result->domain, $area->domains(), true)) {
                return $area;
            }
        }

        return null;
    }

    private function weightOf(SkillResult $result, CarbonImmutable $asOf): float
    {
        $ageInDays = max(0.0, $result->at->diffInSeconds($asOf) / 86400);
        $recency = 0.5 ** ($ageInDays / $this->halfLifeDays);

        return $recency * ($result->fromLevelExam ? $this->levelExamWeight : 1.0);
    }

    private function clamp(float $value): int
    {
        return (int) round(min(100.0, max(0.0, $value)));
    }
}
