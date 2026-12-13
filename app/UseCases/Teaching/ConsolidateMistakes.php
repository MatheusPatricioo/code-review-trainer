<?php

declare(strict_types=1);

namespace App\UseCases\Teaching;

use App\Data\LlmRequest;
use App\Enums\LlmTask;
use App\Models\MistakeSummary;
use App\Models\Review;
use App\Repositories\MistakeSummaryRepository;
use App\Services\Llm\JsonLlmService;
use App\Services\Llm\PromptLoader;
use App\Services\Teaching\ReviewMistakeDescriber;

/**
 * The consolidated mistake summary (spec, section 7, last paragraph): the error patterns that repeat across
 * several failed reviews, the concepts to reinforce and a plan of exercises. Public for feature 7 (level demotion).
 */
final class ConsolidateMistakes
{
    public function __construct(
        private readonly JsonLlmService $jsonLlmService,
        private readonly PromptLoader $promptLoader,
        private readonly ReviewMistakeDescriber $describer,
        private readonly MistakeSummaryRepository $summaries,
    ) {}

    /**
     * @param  non-empty-list<Review>  $reviews
     */
    public function execute(array $reviews): MistakeSummary
    {
        $descriptions = array_map(
            fn (Review $review, int $index): string => '### Failed review '.($index + 1)."\n\n".$this->describer->describe($review),
            $reviews,
            array_keys($reviews),
        );

        $response = $this->jsonLlmService->request(
            new LlmRequest(
                LlmTask::SummarizeMistake,
                $this->promptLoader->load('summarize_consolidated_mistakes', ['level' => $reviews[0]->pullRequest->level->value]),
                implode("\n\n", $descriptions),
            ),
            [
                'patterns' => ['required', 'array', 'min:1'],
                'patterns.*' => ['required', 'string'],
                'impact' => ['required', 'string'],
                'key_concepts' => ['required', 'array', 'min:1'],
                'key_concepts.*' => ['required', 'string'],
                'warning_signs' => ['required', 'array', 'min:1'],
                'warning_signs.*' => ['required', 'string'],
                'exercise_plan' => ['required', 'array', 'min:1'],
                'exercise_plan.*' => ['required', 'string'],
            ],
        );

        $payload = $response->payload;
        $domains = array_unique(array_map(fn (Review $review): string => $review->pullRequest->domain, $reviews));
        $topics = array_unique(array_map(fn (Review $review): string => $review->pullRequest->domain.'/'.$review->pullRequest->topic, $reviews));

        return $this->summaries->createConsolidated(
            [
                'what_went_wrong' => $this->cleanList($payload['patterns']),
                'why_it_matters' => trim($payload['impact']),
                'what_to_know' => $this->cleanList($payload['key_concepts']),
                'how_to_recognize' => $this->cleanList($payload['warning_signs']),
                'exercise_plan' => $this->cleanList($payload['exercise_plan']),
            ],
            $reviews,
            count($domains) === 1 ? $reviews[0]->pullRequest->domain : null,
            count($topics) === 1 ? $reviews[0]->pullRequest->topic : null,
            $response->answeredBy(),
        );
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
