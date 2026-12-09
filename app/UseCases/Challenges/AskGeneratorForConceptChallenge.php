<?php

declare(strict_types=1);

namespace App\UseCases\Challenges;

use App\Data\ConceptAnswerKey;
use App\Data\GeneratedConceptChallenge;
use App\Data\LlmRequest;
use App\Data\PullRequestTopic;
use App\Enums\ChallengeType;
use App\Enums\Level;
use App\Enums\LlmTask;
use App\Services\Llm\JsonLlmService;
use App\Services\Llm\PromptLoader;

/**
 * Asks the generator (API) for one concept or scenario challenge of the AI track, with its answer key.
 */
final class AskGeneratorForConceptChallenge
{
    public function __construct(
        private readonly JsonLlmService $jsonLlmService,
        private readonly PromptLoader $promptLoader,
    ) {}

    public function execute(Level $level, ChallengeType $type, int $difficulty, PullRequestTopic $topic): GeneratedConceptChallenge
    {
        $response = $this->jsonLlmService->request(
            new LlmRequest(
                LlmTask::GenerateConceptChallenge,
                $this->promptLoader->load('generate_concept_challenge', [
                    'type' => $type->value,
                    'level' => $level->value,
                    'level_guidelines' => $level->generationGuidelines(),
                    'type_rules' => $this->typeRules($type),
                ]),
                "Domain: {$topic->domain}\nTopic: {$topic->topic}\nDifficulty: {$difficulty} of 5",
            ),
            [
                'statement' => ['required', 'string', 'min:20'],
                'key_points' => ['required', 'array', 'min:2', 'max:5'],
                'key_points.*' => ['required', 'string'],
                'explanation' => ['required', 'string'],
                'why_question' => ['required', 'string'],
                'why_expected_answer' => ['required', 'string'],
            ],
        );

        $payload = $response->payload;

        return new GeneratedConceptChallenge(
            $level,
            $topic->domain,
            $topic->topic,
            $type,
            $difficulty,
            trim($payload['statement']),
            new ConceptAnswerKey(
                array_values(array_map(fn (string $keyPoint): string => trim($keyPoint), $payload['key_points'])),
                trim($payload['explanation']),
                trim($payload['why_question']),
                trim($payload['why_expected_answer']),
            ),
            $response->answeredBy(),
        );
    }

    private function typeRules(ChallengeType $type): string
    {
        return match ($type) {
            ChallengeType::Concept => 'Type concept: one direct question about the topic (what it is, how it works, when to use it '
                .'and when not to). E.g. "O que é tool calling?", "Quando usar RAG em vez de um prompt longo?".',
            ChallengeType::Scenario => 'Type scenario: a short, realistic product situation (2 to 4 sentences) where the developer '
                .'must choose an approach and justify it. E.g. "O usuário quer perguntar sobre os próprios gastos: tool calling ou RAG? Por quê?".',
        };
    }
}
