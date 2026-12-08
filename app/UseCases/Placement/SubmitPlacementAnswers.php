<?php

declare(strict_types=1);

namespace App\UseCases\Placement;

use App\Enums\PlacementStatus;
use App\Jobs\EvaluatePlacementAnswersJob;
use App\Models\PlacementTest;
use App\Repositories\PlacementQuestionRepository;
use App\Repositories\PlacementTestRepository;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Saves my answers to the current round and sends them to the evaluation in the queue.
 */
final class SubmitPlacementAnswers
{
    public function __construct(
        private readonly PlacementQuestionRepository $questions,
        private readonly PlacementTestRepository $placements,
    ) {}

    /**
     * @param  array<int, string>  $answers  keyed by question id
     */
    public function execute(PlacementTest $test, array $answers): void
    {
        if ($test->status !== PlacementStatus::Answering) {
            throw new InvalidArgumentException("Placement {$test->id} is not waiting for answers.");
        }

        DB::transaction(function () use ($test, $answers): void {
            foreach ($this->questions->ofRound($test, $test->current_round) as $question) {
                $this->questions->saveAnswer($question, trim($answers[$question->id] ?? ''));
            }

            $this->placements->markStatus($test, PlacementStatus::Evaluating);
        });

        EvaluatePlacementAnswersJob::dispatch($test->id);
    }
}
