<?php

declare(strict_types=1);

namespace App\UseCases\Placement;

use App\Data\PlacementAnswerResult;
use App\Data\PlacementDecision;
use App\Enums\Level;
use App\Enums\LevelChangeReason;
use App\Enums\SnapshotOrigin;
use App\Models\PlacementQuestion;
use App\Models\PlacementTest;
use App\Repositories\LevelChangeRepository;
use App\Repositories\PlacementQuestionRepository;
use App\Repositories\PlacementTestRepository;
use App\Repositories\SkillProfileSnapshotRepository;
use App\Repositories\TrainingSettingsRepository;
use App\Services\Placement\PlacementResultBuilder;
use App\UseCases\Profile\SaveSkillProfileSnapshot;
use Illuminate\Support\Facades\DB;

/**
 * The end of the placement (spec 4.4): the result (level, difficulty, strengths, weaknesses and reason), the starting
 * point of the placement's track in the settings, a level change with the "placement" reason and the placement snapshot
 * (the baseline). The reading level is not a settings level: the settings go to dev_1 and the placement records "reading".
 */
final class CompletePlacement
{
    public function __construct(
        private readonly PlacementQuestionRepository $questions,
        private readonly PlacementTestRepository $placements,
        private readonly PlacementResultBuilder $resultBuilder,
        private readonly TrainingSettingsRepository $settings,
        private readonly LevelChangeRepository $levelChanges,
        private readonly SaveSkillProfileSnapshot $saveSnapshot,
        private readonly SkillProfileSnapshotRepository $snapshots,
    ) {}

    public function execute(PlacementTest $test, PlacementDecision $decision): void
    {
        $answers = array_map(fn (PlacementQuestion $question): PlacementAnswerResult => new PlacementAnswerResult(
            $question->round,
            $question->level,
            $question->domain,
            (bool) $question->is_correct,
        ), $this->questions->evaluated($test));

        $result = $this->resultBuilder->build($test->track, $answers, $decision);
        $startingLevel = $decision->startingLevel ?? $test->track->startingLevel();

        DB::transaction(function () use ($test, $decision, $result, $startingLevel): void {
            $this->placements->complete($test, $decision, $result);

            $settings = $this->settings->current();
            $previousLevel = $settings->levelOf($test->track);
            $settingsLevel = $startingLevel->hasPullRequests() ? $startingLevel : Level::Dev1;
            $this->settings->changeLevelOf($settings, $test->track, $settingsLevel, (int) $decision->startingDifficulty);
            $this->levelChanges->create($test->track, $previousLevel, $startingLevel, LevelChangeReason::Placement, [
                'placement_test_id' => $test->id,
                'starting_difficulty' => $decision->startingDifficulty,
                'strengths' => $result->strengths,
                'weaknesses' => $result->weaknesses,
            ]);

            // The placement of one track keeps the placement areas of the other track in the baseline.
            $baseline = $result->skillProfile->overlaidOn($this->snapshots->latestPlacement()?->profile());
            $this->saveSnapshot->saveValues(SnapshotOrigin::Placement, $baseline);
        });
    }
}
