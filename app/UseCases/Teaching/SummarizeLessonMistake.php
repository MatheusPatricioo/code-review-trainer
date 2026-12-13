<?php

declare(strict_types=1);

namespace App\UseCases\Teaching;

use App\Data\LlmRequest;
use App\Enums\LlmTask;
use App\Models\Lesson;
use App\Models\MistakeSummary;
use App\Models\Review;
use App\Repositories\ExerciseRepository;
use App\Repositories\MistakeSummaryRepository;
use App\Services\Llm\JsonLlmService;
use App\Services\Llm\PromptLoader;
use App\Services\Teaching\MasteryEvaluator;
use App\Services\Teaching\MissedExercisesDescriber;
use App\Services\Teaching\ReviewMistakeDescriber;

/**
 * The mistake summary of the current round (spec, section 7, item 2), written by the local model
 * from the pull request, the answer key and my review.
 *
 * The JSON keys differ from the columns on purpose: with "what_to_know", qwen2.5 drifted into Chinese right after
 * "what_to" in the real tests, and plain keys avoid it.
 */
final class SummarizeLessonMistake
{
    public function __construct(
        private readonly JsonLlmService $jsonLlmService,
        private readonly PromptLoader $promptLoader,
        private readonly ReviewMistakeDescriber $describer,
        private readonly MistakeSummaryRepository $summaries,
        private readonly MissedExercisesDescriber $missedExercisesDescriber,
        private readonly ExerciseRepository $exercises,
        private readonly MasteryEvaluator $masteryEvaluator,
    ) {}

    public function execute(Lesson $lesson): MistakeSummary
    {
        [$description, $review] = $this->whatWentWrong($lesson);

        $response = $this->jsonLlmService->request(
            new LlmRequest(
                LlmTask::SummarizeMistake,
                $this->promptLoader->load('summarize_mistake', ['level' => $lesson->level]),
                $description,
            ),
            [
                'mistakes' => ['required', 'array', 'min:1'],
                'mistakes.*' => ['required', 'string'],
                'impact' => ['required', 'string'],
                'key_concepts' => ['required', 'array', 'min:1'],
                'key_concepts.*' => ['required', 'string'],
                'warning_signs' => ['required', 'array', 'min:1'],
                'warning_signs.*' => ['required', 'string'],
                'misread_code' => ['required', 'boolean'],
            ],
        );

        $payload = $response->payload;

        return $this->summaries->createForLesson($lesson, [
            'what_went_wrong' => $this->cleanList($payload['mistakes']),
            'why_it_matters' => trim($payload['impact']),
            'what_to_know' => $this->cleanList($payload['key_concepts']),
            'how_to_recognize' => $this->cleanList($payload['warning_signs']),
            'misread_code' => (bool) $payload['misread_code'],
        ], [$review], $response->answeredBy());
    }

    /**
     * Round 1: the failed review. Later rounds: the final pull request of the previous round when I failed it,
     * otherwise the exercises of the previous round I did not get right.
     *
     * @return array{string, Review}
     */
    private function whatWentWrong(Lesson $lesson): array
    {
        $previousRound = $lesson->round - 1;

        if ($previousRound === 0) {
            return [$this->describer->describe($lesson->originReview), $lesson->originReview];
        }

        $failedFinalReview = $lesson->final_pull_request_round === $previousRound ? $lesson->finalPullRequest?->review : null;

        if ($failedFinalReview !== null) {
            return [
                "This is the final pull request of the lesson (round {$previousRound}): the trainee mastered the exercises but failed this review.\n\n"
                    .$this->describer->describe($failedFinalReview),
                $failedFinalReview,
            ];
        }

        $missed = $this->exercises->missedInRound($lesson, $previousRound, $this->masteryEvaluator->countsAsRight(...));

        return [$this->missedExercisesDescriber->describe($lesson, $previousRound, $missed), $lesson->originReview];
    }

    /**
     * @param  array<string>  $items  the LLM may send an object instead of a list
     * @return list<string>
     */
    private function cleanList(array $items): array
    {
        return array_values(array_map(trim(...), $items));
    }
}
