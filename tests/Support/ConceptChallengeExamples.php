<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Enums\ChallengeType;
use App\Enums\Level;
use App\Enums\PullRequestStatus;
use App\Models\ConceptChallenge;

/**
 * Concept challenges and LLM answers for the AI track tests.
 */
final class ConceptChallengeExamples
{
    /**
     * @return array<string, mixed>
     */
    public static function generatedPayload(): array
    {
        return [
            'statement' => 'O que é tool calling e quando ele é melhor que pedir a resposta direto ao modelo?',
            'key_points' => [
                'O modelo devolve o nome da ferramenta e os argumentos; quem executa é o código.',
                'Os argumentos precisam ser validados antes de executar.',
                'Serve para dados atuais ou ações no sistema que o modelo não tem.',
            ],
            'explanation' => 'Com tool calling o modelo escolhe uma ferramenta declarada e devolve os argumentos em JSON.',
            'why_question' => 'Por que validar os argumentos que o modelo devolve?',
            'why_expected_answer' => 'Porque a saída do modelo é dado não confiável e pode vir errada ou manipulada por prompt injection.',
        ];
    }

    /**
     * @param  list<int>  $coveredKeyPoints  numbers from 1, as the evaluator writes them
     * @param  list<string>  $wrongStatements
     * @return array<string, mixed>
     */
    public static function evaluationPayload(array $coveredKeyPoints, string $whyVerdict = 'correct', array $wrongStatements = []): array
    {
        return [
            'covered_key_points' => $coveredKeyPoints,
            'wrong_statements' => $wrongStatements,
            'why_verdict' => $whyVerdict,
            'feedback' => 'Você explicou bem quem executa a ferramenta.',
        ];
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    public static function readyChallenge(array $overrides = []): ConceptChallenge
    {
        $payload = self::generatedPayload();

        return ConceptChallenge::query()->create([
            'track' => 'ai',
            'level' => Level::AiFundamentals,
            'domain' => 'tool_calling',
            'topic' => 'what tool calling (function calling) is',
            'type' => ChallengeType::Concept,
            'difficulty' => 1,
            'statement' => $payload['statement'],
            'answer_key' => [
                'key_points' => $payload['key_points'],
                'explanation' => $payload['explanation'],
                'why_question' => $payload['why_question'],
                'why_expected_answer' => $payload['why_expected_answer'],
            ],
            'status' => PullRequestStatus::Ready,
            'generated_by' => 'gemini/gemini-model',
            'validated_by' => 'groq/groq-model',
            ...$overrides,
        ]);
    }
}
