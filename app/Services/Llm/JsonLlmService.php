<?php

declare(strict_types=1);

namespace App\Services\Llm;

use App\Contracts\LlmClient;
use App\Data\JsonLlmResponse;
use App\Data\LlmRequest;
use App\Exceptions\InvalidLlmResponseException;
use Illuminate\Contracts\Validation\Factory as ValidatorFactory;
use Illuminate\Support\Facades\Log;
use JsonException;

/**
 * Asks the LLM for JSON, validates it and asks once more when the answer is invalid.
 */
final class JsonLlmService
{
    private const int MAX_ATTEMPTS = 2;

    public function __construct(
        private readonly LlmClient $llmClient,
        private readonly ValidatorFactory $validatorFactory,
    ) {}

    /**
     * @param  array<string, mixed>  $rules  Laravel validation rules for the decoded payload.
     * @param  bool  $rejectUnknownKeys  refuse any top-level key the rules do not name (nested objects use the "array:keys" rule).
     */
    public function request(LlmRequest $request, array $rules, bool $rejectUnknownKeys = false): JsonLlmResponse
    {
        $currentRequest = $request;
        $problem = '';

        for ($attempt = 1; $attempt <= self::MAX_ATTEMPTS; $attempt++) {
            $response = $this->llmClient->send($currentRequest);
            $content = $response->content;
            $problem = $this->findProblem($content, $rules, $rejectUnknownKeys);

            if ($problem === null) {
                return new JsonLlmResponse($this->decode($content), $response);
            }

            // A local-only task reads personal data (the resume): its answer never goes to the log.
            Log::warning('The LLM answered with invalid JSON.', [
                'task' => $request->task->value,
                'attempt' => $attempt,
                'problem' => $problem,
                'content' => $request->task->isLocalOnly() ? '(not logged: local-only task)' : mb_substr($content, 0, 2000),
            ]);

            $currentRequest = $this->withCorrection($request, $problem);
        }

        throw InvalidLlmResponseException::afterRetry($request->task, $problem);
    }

    /**
     * @param  array<string, mixed>  $rules
     */
    private function findProblem(string $content, array $rules, bool $rejectUnknownKeys): ?string
    {
        try {
            $payload = $this->decode($content);
        } catch (JsonException $exception) {
            return 'The answer is not valid JSON: '.$exception->getMessage();
        }

        if ($rejectUnknownKeys) {
            $allowedKeys = array_unique(array_map(fn (string $rule): string => explode('.', $rule)[0], array_keys($rules)));
            $unknownKeys = array_diff(array_map(strval(...), array_keys($payload)), $allowedKeys);

            if ($unknownKeys !== []) {
                return 'The answer has fields that were not asked for: '.implode(', ', $unknownKeys).'.';
            }
        }

        $validator = $this->validatorFactory->make($payload, $rules);

        if ($validator->fails()) {
            return implode(' ', $validator->errors()->all());
        }

        return null;
    }

    /**
     * @return array<mixed>
     *
     * @throws JsonException
     */
    private function decode(string $content): array
    {
        $json = $this->stripCodeFence($content);

        try {
            $decoded = json_decode($json, true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            $decoded = json_decode($this->escapeLoneBackslashes($json), true);

            if ($decoded === null) {
                throw $exception;
            }
        }

        if (! is_array($decoded)) {
            throw new JsonException('Expected a JSON object.');
        }

        return $decoded;
    }

    /**
     * LLMs often write PHP namespaces inside JSON strings without escaping them ("App\Models"),
     * and "\M" is not a valid JSON escape. Doubles every backslash that does not start a valid escape.
     * "\$" is the exception: the model escaped a dollar sign, so it becomes a plain "$".
     */
    private function escapeLoneBackslashes(string $json): string
    {
        // Valid escapes are matched first and kept, so the second backslash of "\\" is never doubled.
        return (string) preg_replace_callback(
            '/\\\\(?:["\\\\\/bfnrt]|u[0-9a-fA-F]{4})|\\\\\$|\\\\/',
            fn (array $match): string => match ($match[0]) {
                '\\$' => '$',
                '\\' => '\\\\',
                default => $match[0],
            },
            $json,
        );
    }

    private function stripCodeFence(string $content): string
    {
        $trimmed = trim($content);

        if (preg_match('/^```(?:json)?\s*(.*?)\s*```$/s', $trimmed, $match) === 1) {
            return $match[1];
        }

        return $trimmed;
    }

    private function withCorrection(LlmRequest $request, string $problem): LlmRequest
    {
        $correction = "\n\nYour previous answer was rejected. Problem: {$problem}\n"
            .'Answer again with only the JSON object, following the requested format exactly.';

        return new LlmRequest(
            $request->task,
            $request->systemPrompt,
            $request->userPrompt.$correction,
            $request->expectsJson,
        );
    }
}
