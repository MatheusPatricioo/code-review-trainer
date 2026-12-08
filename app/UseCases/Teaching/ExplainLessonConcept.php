<?php

declare(strict_types=1);

namespace App\UseCases\Teaching;

use App\Data\LlmRequest;
use App\Enums\Level;
use App\Enums\LlmTask;
use App\Models\Lesson;
use App\Models\MistakeSummary;
use App\Repositories\LessonRepository;
use App\Repositories\MistakeSummaryRepository;
use App\Services\Llm\JsonLlmService;
use App\Services\Llm\PromptLoader;
use LogicException;

/**
 * The local model explains the concept behind the mistake at the depth of my level (spec, section 7, item 3).
 * From the second round on, it writes a reinforcement instead.
 */
final class ExplainLessonConcept
{
    public function __construct(
        private readonly JsonLlmService $jsonLlmService,
        private readonly PromptLoader $promptLoader,
        private readonly MistakeSummaryRepository $summaries,
        private readonly LessonRepository $lessons,
    ) {}

    public function execute(Lesson $lesson): void
    {
        $summary = $this->summaries->forRound($lesson, $lesson->round)
            ?? throw new LogicException("Lesson {$lesson->id} has no mistake summary for round {$lesson->round}.");

        $response = $this->jsonLlmService->request(
            new LlmRequest(
                LlmTask::ExplainConcept,
                $this->promptLoader->load('explain_concept', ['depth' => Level::from($lesson->level)->explanationDepth()]),
                $this->userPrompt($lesson, $summary),
            ),
            [
                'messages' => ['required', 'array', 'min:1'],
                'messages.*' => ['required', 'string'],
            ],
        );

        $this->lessons->saveExplanation($lesson, array_values(array_map(trim(...), $response->payload['messages'])));
    }

    private function userPrompt(Lesson $lesson, MistakeSummary $summary): string
    {
        $prompt = "Topic: {$lesson->domain} / {$lesson->topic}\n\n"
            ."What the trainee got wrong:\n- ".implode("\n- ", $summary->what_went_wrong)."\n\n"
            ."Why it matters: {$summary->why_it_matters}\n\n"
            ."Key concepts:\n- ".implode("\n- ", $summary->what_to_know);

        if ($lesson->round > 1) {
            $prompt .= "\n\nRound {$lesson->round}: the trainee did not master the topic yet. Explanation already given:\n- "
                .implode("\n- ", $lesson->explanationMessages());
        }

        return $prompt;
    }
}
