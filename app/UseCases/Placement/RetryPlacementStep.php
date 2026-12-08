<?php

declare(strict_types=1);

namespace App\UseCases\Placement;

use App\Enums\PlacementStatus;
use App\Jobs\EvaluatePlacementAnswersJob;
use App\Jobs\GeneratePlacementQuestionsJob;
use App\Models\PlacementQuestion;
use App\Models\PlacementTest;
use App\Repositories\PlacementQuestionRepository;
use App\Repositories\PlacementTestRepository;

/**
 * "Try again" after a failed generation or evaluation: picks up the step where the placement stopped.
 */
final class RetryPlacementStep
{
    public function __construct(
        private readonly PlacementQuestionRepository $questions,
        private readonly PlacementTestRepository $placements,
    ) {}

    public function execute(PlacementTest $test): void
    {
        if ($test->status !== PlacementStatus::Failed) {
            return;
        }

        $round = $this->questions->ofRound($test, $test->current_round);

        if ($round === []) {
            $this->placements->markStatus($test, PlacementStatus::GeneratingQuestions);
            GeneratePlacementQuestionsJob::dispatch($test->id);

            return;
        }

        $answered = array_filter($round, fn (PlacementQuestion $question): bool => $question->answer !== null);

        if (count($answered) === count($round)) {
            $this->placements->markStatus($test, PlacementStatus::Evaluating);
            EvaluatePlacementAnswersJob::dispatch($test->id);

            return;
        }

        $this->placements->markStatus($test, PlacementStatus::Answering);
    }
}
