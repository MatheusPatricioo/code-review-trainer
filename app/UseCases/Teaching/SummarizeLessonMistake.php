<?php

declare(strict_types=1);

namespace App\UseCases\Teaching;

use App\Data\LlmRequest;
use App\Enums\LlmTask;
use App\Models\Lesson;
use App\Models\MistakeSummary;
use App\Repositories\MistakeSummaryRepository;
use App\Services\Llm\JsonLlmService;
use App\Services\Llm\PromptLoader;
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
    ) {}

    public function execute(Lesson $lesson): MistakeSummary
    {
        $review = $lesson->originReview;

        $response = $this->jsonLlmService->request(
            new LlmRequest(
                LlmTask::SummarizeMistake,
                $this->promptLoader->load('summarize_mistake', ['level' => $lesson->level]),
                $this->describer->describe($review),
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
     * @param  list<string>  $items
     * @return list<string>
     */
    private function cleanList(array $items): array
    {
        return array_values(array_map(trim(...), $items));
    }
}
