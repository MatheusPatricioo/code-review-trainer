<?php

declare(strict_types=1);

namespace App\UseCases\Reviews;

use App\Data\DeepDiveJudgement;
use App\Data\LlmRequest;
use App\Enums\LlmTask;
use App\Models\DeepDive;
use App\Models\FollowUpQuestion;
use App\Repositories\DeepDiveRepository;
use App\Services\Llm\JsonLlmService;
use App\Services\Llm\PromptLoader;
use App\Services\Reviews\DepthScoreCalculator;
use Illuminate\Validation\Rule;

/**
 * The deep dive model compares my deep dive with the expected concepts and judges the follow-up answers (language);
 * the depth score is calculated in PHP (spec, section 4.1).
 */
final class EvaluateDeepDive
{
    public function __construct(
        private readonly JsonLlmService $jsonLlmService,
        private readonly PromptLoader $promptLoader,
        private readonly DepthScoreCalculator $depthScoreCalculator,
        private readonly DeepDiveRepository $deepDives,
    ) {}

    /**
     * @return float the depth score, from 0 to 1
     */
    public function execute(DeepDive $deepDive): float
    {
        $concepts = $deepDive->review->pullRequest->answerKey()->expectedDeepDiveConcepts;
        $questions = $deepDive->followUpQuestions()->get();
        $positions = $questions->pluck('position')->all();

        $response = $this->jsonLlmService->request(
            new LlmRequest(LlmTask::EvaluateDeepDive, $this->promptLoader->load('evaluate_deep_dive', []), $this->userPrompt($deepDive, $concepts)),
            [
                'concepts_covered' => ['present', 'array'],
                'concepts_covered.*' => ['string', 'distinct', Rule::in($concepts)],
                'technical_accuracy' => ['required', 'numeric', 'between:0,10'],
                'trade_offs' => ['required', 'numeric', 'between:0,10'],
                'follow_up_answers' => ['present', 'array', 'size:'.count($positions)],
                'follow_up_answers.*.position' => ['required', 'integer', 'distinct', Rule::in($positions)],
                'follow_up_answers.*.score' => ['required', 'numeric', 'between:0,10'],
                'follow_up_answers.*.feedback' => ['required', 'string'],
                'feedback' => ['required', 'string'],
            ],
        );

        $payload = $response->payload;
        /** @var list<array{position: int|string, score: float|int|string, feedback: string}> $followUpAnswers */
        $followUpAnswers = $payload['follow_up_answers'];
        $answers = collect($followUpAnswers)->sortBy('position')->values();

        $judgement = new DeepDiveJudgement(
            conceptsCovered: array_values(array_map('strval', $payload['concepts_covered'])),
            technicalAccuracy: (float) $payload['technical_accuracy'],
            tradeOffs: (float) $payload['trade_offs'],
            followUpScores: $answers->map(fn (array $answer): float => (float) $answer['score'])->all(),
            followUpFeedback: $answers->map(fn (array $answer): string => trim((string) $answer['feedback']))->all(),
            feedback: trim((string) $payload['feedback']),
        );

        $depthScore = $this->depthScoreCalculator->calculate($judgement, count($concepts));
        $this->deepDives->saveEvaluation($deepDive, $judgement, $depthScore, $response->answeredBy());

        return $depthScore;
    }

    /**
     * @param  list<string>  $concepts
     */
    private function userPrompt(DeepDive $deepDive, array $concepts): string
    {
        $pullRequest = $deepDive->review->pullRequest;
        $answers = $deepDive->followUpQuestions
            ->map(fn (FollowUpQuestion $question): string => "Position {$question->position}\nQuestion: {$question->question}\nAnswer: {$question->answer}")
            ->implode("\n\n");

        return "Pull request ({$pullRequest->domain} / {$pullRequest->topic}): {$pullRequest->title}"
            ."\n\nExpected concepts:\n- ".implode("\n- ", $concepts)
            ."\n\nTrainee deep dive:\n{$deepDive->text}"
            ."\n\nFollow-up questions and answers:\n".($answers === '' ? '(none)' : $answers);
    }
}
