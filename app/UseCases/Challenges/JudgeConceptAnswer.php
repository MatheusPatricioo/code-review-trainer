<?php

declare(strict_types=1);

namespace App\UseCases\Challenges;

use App\Data\ConceptAnswerJudgement;
use App\Data\LlmRequest;
use App\Enums\LlmTask;
use App\Enums\WhyVerdict;
use App\Models\ConceptAnswer;
use App\Services\Llm\JsonLlmService;
use App\Services\Llm\LlmModelResolver;
use App\Services\Llm\PromptLoader;
use Illuminate\Validation\Rule;

/**
 * The validator (never the model that wrote the answer key) judges the meaning of my answers: which key points I
 * covered, any wrong statement and the "why". No numbers come from it.
 */
final class JudgeConceptAnswer
{
    public function __construct(
        private readonly JsonLlmService $jsonLlmService,
        private readonly PromptLoader $promptLoader,
        private readonly LlmModelResolver $modelResolver,
    ) {}

    public function execute(ConceptAnswer $answer): ConceptAnswerJudgement
    {
        // Resolved first: refuses (SameModelValidationException) before any call when the judge is the generator.
        $judge = $this->modelResolver->resolve(LlmTask::EvaluateConceptAnswer);
        $answerKey = $answer->challenge->answerKey();

        $payload = $this->jsonLlmService->request(
            new LlmRequest(LlmTask::EvaluateConceptAnswer, $this->promptLoader->load('evaluate_concept_answer', []), $this->describe($answer)),
            [
                'covered_key_points' => ['present', 'array'],
                'covered_key_points.*' => ['integer', 'between:1,'.count($answerKey->keyPoints)],
                'wrong_statements' => ['present', 'array'],
                'wrong_statements.*' => ['string'],
                'why_verdict' => ['required', Rule::enum(WhyVerdict::class)],
                'feedback' => ['required', 'string'],
            ],
        )->payload;

        return new ConceptAnswerJudgement(
            array_values(array_map(fn (int $number): int => $number - 1, $payload['covered_key_points'])),
            array_values($payload['wrong_statements']),
            WhyVerdict::from($payload['why_verdict']),
            trim($payload['feedback']),
            "{$judge->provider}/{$judge->model}",
        );
    }

    private function describe(ConceptAnswer $answer): string
    {
        $challenge = $answer->challenge;
        $answerKey = $challenge->answerKey();
        $keyPoints = array_map(fn (string $keyPoint, int $index): string => ($index + 1).". {$keyPoint}", $answerKey->keyPoints, array_keys($answerKey->keyPoints));

        return implode("\n\n", [
            "Challenge ({$challenge->type->value}, topic {$challenge->domain} / {$challenge->topic}):\n{$challenge->statement}",
            "Key points:\n".implode("\n", $keyPoints),
            "Explanation:\n{$answerKey->explanation}",
            "\"Why\" question:\n{$answerKey->whyQuestion}",
            "Expected answer to the \"why\" question:\n{$answerKey->whyExpectedAnswer}",
            "Developer's answer:\n{$answer->answer}",
            "Developer's answer to the \"why\" question:\n{$answer->why_answer}",
        ]);
    }
}
