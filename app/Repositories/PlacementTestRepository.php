<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Data\PlacementDecision;
use App\Data\PlacementResult;
use App\Data\TechnicalProfile;
use App\Enums\Level;
use App\Enums\PlacementStatus;
use App\Enums\Track;
use App\Models\PlacementTest;

final class PlacementTestRepository
{
    public function create(Track $track, PlacementStatus $status, ?TechnicalProfile $profile = null): PlacementTest
    {
        return PlacementTest::query()->create([
            'track' => $track,
            'status' => $status,
            ...($profile === null ? [] : $this->profileColumns($profile)),
        ]);
    }

    public function latest(Track $track): ?PlacementTest
    {
        return PlacementTest::query()->where('track', $track->value)->latest('id')->first();
    }

    public function saveTechnicalProfile(PlacementTest $test, TechnicalProfile $profile, PlacementStatus $status): void
    {
        $test->update([...$this->profileColumns($profile), 'status' => $status, 'error' => null]);
    }

    public function startRound(PlacementTest $test, int $round, Level $level, int $size): void
    {
        $test->update([
            'current_round' => $round,
            'current_level' => $level,
            'current_round_size' => $size,
            'status' => PlacementStatus::GeneratingQuestions,
            'error' => null,
        ]);
    }

    public function complete(PlacementTest $test, PlacementDecision $decision, PlacementResult $result): void
    {
        $test->update([
            'status' => PlacementStatus::Completed,
            'starting_level' => $decision->startingLevel,
            'starting_difficulty' => $decision->startingDifficulty,
            'strengths' => $result->strengths,
            'weaknesses' => $result->weaknesses,
            'reason' => $result->reason,
            'error' => null,
            'completed_at' => now(),
        ]);
    }

    public function markStatus(PlacementTest $test, PlacementStatus $status, ?string $error = null): void
    {
        $test->update(['status' => $status, 'error' => $error]);
    }

    /**
     * "I can delete the technical list in the settings" (spec 4.4): the results stay, the list goes.
     */
    public function deleteTechnicalLists(): void
    {
        PlacementTest::query()->update(['technologies' => null, 'declared_level' => null, 'roles' => null]);
    }

    /**
     * @return array<string, mixed>
     */
    private function profileColumns(TechnicalProfile $profile): array
    {
        $stored = $profile->toArray();

        return ['technologies' => $stored['technologies'], 'declared_level' => $stored['declared_level'], 'roles' => $stored['roles']];
    }
}
