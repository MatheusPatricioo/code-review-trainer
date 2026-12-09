<?php

declare(strict_types=1);

namespace App\UseCases\Placement;

use App\Services\Placement\FirstRoundLevel;
use App\Data\TechnicalProfile;
use App\Enums\PlacementStatus;
use App\Jobs\GeneratePlacementQuestionsJob;
use App\Models\PlacementTest;
use App\Repositories\PlacementTestRepository;
use Illuminate\Support\Facades\DB;

/**
 * I checked and edited the technical list: it is saved and the first round starts (FirstRoundLevel), with questions
 * generated from the list only (spec, section 4.4).
 */
final class SaveTechnicalProfile
{
    public function __construct(
        private readonly PlacementTestRepository $placements,
        private readonly FirstRoundLevel $firstRoundLevel,
    ) {}

    public function execute(PlacementTest $test, TechnicalProfile $profile): void
    {
        DB::transaction(function () use ($test, $profile): void {
            $this->placements->saveTechnicalProfile($test, $profile, PlacementStatus::ReviewingTechnologies);
            $this->placements->startRound($test, 1, $this->firstRoundLevel->for($test->track, $profile), (int) config('placement.rounds.first_size'));
        });

        GeneratePlacementQuestionsJob::dispatch($test->id);
    }
}
