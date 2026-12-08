<?php

declare(strict_types=1);

namespace App\UseCases\Placement;

use App\Data\LlmRequest;
use App\Data\PlacementRound;
use App\Enums\LlmTask;
use App\Exceptions\InvalidGeneratedContentException;
use App\Jobs\GeneratePlacementQuestionsJob;
use App\Models\PlacementQuestion;
use App\Models\PlacementTest;
use App\Repositories\PlacementQuestionRepository;
use App\Repositories\PlacementTestRepository;
use App\Services\Llm\JsonLlmService;
use App\Services\Llm\PromptLoader;
use App\Services\Placement\PlacementRules;
use Illuminate\Support\Facades\DB;

/**
 * Judges my answers to the current round with the same rigor as the reviews (spec 4.4 and 6), then lets the PHP rules
 * decide: start somewhere, or one more round of the level below.
 */
final class EvaluatePlacementAnswers
{
    public function __construct(
        private readonly JsonLlmService $jsonLlmService,
        private readonly PromptLoader $promptLoader,
        private readonly PlacementQuestionRepository $questions,
        private readonly PlacementTestRepository $placements,
        private readonly PlacementRules $rules,
        private readonly CompletePlacement $completePlacement,
    ) {}

    public function execute(PlacementTest $test): void
    {
        $questions = $this->questions->ofRound($test, $test->current_round);

        $response = $this->jsonLlmService->request(
            new LlmRequest(
                LlmTask::EvaluatePlacementAnswers,
                $this->promptLoader->load('evaluate_placement_answers', []),
                implode("\n\n", array_map($this->describe(...), $questions)),
            ),
            [
                'evaluations' => ['required', 'array', 'size:'.count($questions)],
                'evaluations.*.position' => ['required', 'integer', 'distinct'],
                'evaluations.*.correct' => ['required', 'boolean'],
                'evaluations.*.feedback' => ['required', 'string'],
            ],
        );

        $evaluations = array_column($response->payload['evaluations'], null, 'position');
        $correct = 0;

        foreach ($questions as $question) {
            if (! isset($evaluations[$question->position])) {
                throw new InvalidGeneratedContentException("The evaluation has no answer for question {$question->position}.");
            }
        }

        DB::transaction(function () use ($questions, $evaluations, $response, &$correct): void {
            foreach ($questions as $question) {
                $evaluation = $evaluations[$question->position];
                // An empty answer is never right, whatever the evaluator says.
                $isCorrect = (bool) $evaluation['correct'] && $question->answer !== null && $question->answer !== '';
                $correct += $isCorrect ? 1 : 0;
                $this->questions->saveEvaluation($question, $isCorrect, trim((string) $evaluation['feedback']), $response->answeredBy());
            }
        });

        $decision = $this->rules->decide(new PlacementRound($test->current_round, $test->current_level, count($questions), $correct));

        if ($decision->isFinal()) {
            $this->completePlacement->execute($test, $decision);

            return;
        }

        $this->placements->startRound($test, $test->current_round + 1, $decision->nextRoundLevel, (int) config('placement.rounds.follow_up_size'));
        GeneratePlacementQuestionsJob::dispatch($test->id);
    }

    private function describe(PlacementQuestion $question): string
    {
        $parts = ["Question {$question->position} ({$question->format->value}, level {$question->level->value}):", $question->statement];

        if ($question->code !== null) {
            $parts[] = "Code:\n{$question->code}";
        }

        $parts[] = "Answer key (hidden from the trainee):\n{$question->answer_key}";
        $parts[] = "Trainee's answer:\n".($question->answer === null || $question->answer === '' ? '(no answer)' : $question->answer);

        return implode("\n", $parts);
    }
}
