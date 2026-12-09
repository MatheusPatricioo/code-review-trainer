<?php

declare(strict_types=1);

namespace App\UseCases\Challenges;

use App\Data\ChallengeVerdict;
use App\Data\GeneratedConceptChallenge;
use App\Data\LlmRequest;
use App\Enums\LlmTask;
use App\Services\Llm\JsonLlmService;
use App\Services\Llm\LlmModelResolver;
use App\Services\Llm\PromptLoader;

/**
 * The independent validator (another provider) checks a generated challenge and its answer key (spec, section 5.4).
 */
final class CheckConceptChallenge
{
    public function __construct(
        private readonly JsonLlmService $jsonLlmService,
        private readonly PromptLoader $promptLoader,
        private readonly LlmModelResolver $modelResolver,
    ) {}

    public function execute(GeneratedConceptChallenge $challenge): ChallengeVerdict
    {
        // Resolved first: refuses (SameModelValidationException) before any call when the validator is the generator.
        $validator = $this->modelResolver->resolve(LlmTask::CheckConceptChallenge);

        $payload = $this->jsonLlmService->request(
            new LlmRequest(LlmTask::CheckConceptChallenge, $this->promptLoader->load('check_concept_challenge', []), $this->describe($challenge)),
            [
                'approved' => ['required', 'boolean'],
                'problems' => ['present', 'nullable', 'string'],
            ],
        )->payload;

        return new ChallengeVerdict((bool) $payload['approved'], trim((string) $payload['problems']), "{$validator->provider}/{$validator->model}");
    }

    private function describe(GeneratedConceptChallenge $challenge): string
    {
        $answerKey = $challenge->answerKey;
        $keyPoints = array_map(fn (string $keyPoint, int $index): string => ($index + 1).". {$keyPoint}", $answerKey->keyPoints, array_keys($answerKey->keyPoints));

        return implode("\n\n", [
            "Topic: {$challenge->domain} / {$challenge->topic}",
            "Stage: {$challenge->level->value}. Type: {$challenge->type->value}. Difficulty: {$challenge->difficulty} of 5",
            "Statement:\n{$challenge->statement}",
            "Key points:\n".implode("\n", $keyPoints),
            "Explanation:\n{$answerKey->explanation}",
            "\"Why\" question:\n{$answerKey->whyQuestion}",
            "Expected answer to the \"why\" question:\n{$answerKey->whyExpectedAnswer}",
        ]);
    }
}
