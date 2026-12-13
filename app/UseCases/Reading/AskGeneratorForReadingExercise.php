<?php

declare(strict_types=1);

namespace App\UseCases\Reading;

use App\Data\GeneratedReadingExercise;
use App\Data\LlmRequest;
use App\Data\ReadingExerciseSpecification;
use App\Enums\LlmTask;
use App\Enums\ReadingExerciseType;
use App\Services\Llm\JsonLlmService;
use App\Services\Llm\PromptLoader;

/**
 * Asks the generator for the code and what the question points at. It never gives the right answer:
 * that comes from running the code (or, for explanations, from a description checked by the validator).
 */
final class AskGeneratorForReadingExercise
{
    public function __construct(
        private readonly JsonLlmService $jsonLlmService,
        private readonly PromptLoader $promptLoader,
    ) {}

    public function execute(ReadingExerciseSpecification $specification): GeneratedReadingExercise
    {
        $type = $specification->type;
        $stage = $specification->stageSettings();

        $systemPrompt = $this->promptLoader->load('generate_reading_exercise', [
            'type' => $type->value,
            'construct' => $specification->constructDescription(),
            'min_lines' => $stage['min_lines'],
            'max_lines' => $stage['max_lines'],
            'shape' => $stage['shape'] === 'class'
                ? 'one small class with more than one method (no other top-level code)'
                : 'one top-level function (small closures inside are fine)',
            'type_instructions' => $this->instructions($type),
            'topic_instructions' => $specification->topic === null ? '' : "Topic: {$specification->topic}. The trainee is in a lesson about it: "
                .'the code must be about this topic, and the tricky detail should be part of it. Keep every rule below '
                .'(no database, no I/O): model the topic with strings and arrays.',
            'json_format' => $this->jsonFormat($type),
        ]);

        $response = $this->jsonLlmService->request(
            new LlmRequest(LlmTask::GenerateReadingExercise, $systemPrompt, 'Write the exercise now.'),
            $this->rules($type),
        );

        $payload = $response->payload;

        return new GeneratedReadingExercise(
            trim($payload['subject_name']),
            trim($payload['code']),
            isset($payload['call_expression']) ? trim($payload['call_expression']) : null,
            $response->answeredBy(),
            $payload['variable'] ?? null,
            $payload['line_excerpt'] ?? null,
            isset($payload['occurrence']) ? (int) $payload['occurrence'] : null,
            array_values($payload['branch_excerpts'] ?? []),
            $payload['reference_description'] ?? null,
            array_values(array_map(trim(...), $payload['sample_calls'] ?? [])),
        );
    }

    private function instructions(ReadingExerciseType $type): string
    {
        return match ($type) {
            ReadingExerciseType::PredictOutput => 'The question will be: "what does the call return?".',
            ReadingExerciseType::TraceVariable => 'The question will be: "what is the value of $variable right after this line runs for the N-th time?". '
                .'"variable" is the variable name without $. "line_excerpt" is the exact text of ONE line that assigns that variable '
                .'(inside a loop or a repeated call is best), and it must appear only once in the code. "occurrence" is N (1 or more).',
            ReadingExerciseType::CountIterations => 'The question will be: "how many times does this line run?". '
                .'"line_excerpt" is the exact text of ONE line inside a loop body (or the first line of a recursive function body), '
                .'and it must appear only once in the code.',
            ReadingExerciseType::WhichBranch => 'The question will be: "which of these lines runs?". Use if / elseif / else or switch '
                .'(not match or the ternary operator). "branch_excerpts" lists 2 to 4 exact texts, each the FIRST line inside a '
                .'different branch body, each appearing only once in the code. Exactly one of them must run for the call.',
            ReadingExerciseType::ExplainFunction => 'The trainee will explain what the code does; the name will be replaced by a neutral one. '
                .'"reference_description" says precisely what it does, including the tricky detail. '
                .'"sample_calls" lists 2 to 4 call expressions with literal arguments that show the behavior (include an edge case). '
                .'"call_expression" may be null.',
            ReadingExerciseType::NameMismatch => 'The name of the subject must be MISLEADING: a realistic name that promises something '
                .'the body does not do (e.g. "averageOf" that returns the sum). "reference_description" says what it really does '
                .'and how that differs from the name. "sample_calls" lists 2 to 4 call expressions with literal arguments that show '
                .'the real behavior. "call_expression" may be null.',
        };
    }

    private function jsonFormat(ReadingExerciseType $type): string
    {
        $common = '"subject_name": "<name>", "code": "<the code>", "call_expression": "<one expression>"';

        return '{'.$common.match ($type) {
            ReadingExerciseType::PredictOutput => '',
            ReadingExerciseType::TraceVariable => ', "variable": "<name without $>", "line_excerpt": "<one line>", "occurrence": 2',
            ReadingExerciseType::CountIterations => ', "line_excerpt": "<one line>"',
            ReadingExerciseType::WhichBranch => ', "branch_excerpts": ["<first line of a branch>", "<first line of another>"]',
            ReadingExerciseType::ExplainFunction, ReadingExerciseType::NameMismatch => ', "reference_description": "<what it really does>", "sample_calls": ["<call>", "<call>"]',
        }.'}';
    }

    /**
     * @return array<string, list<string>>
     */
    private function rules(ReadingExerciseType $type): array
    {
        $rules = [
            'subject_name' => ['required', 'string', 'regex:/^[A-Za-z_][A-Za-z0-9_]*$/'],
            'code' => ['required', 'string'],
            'call_expression' => $type->isAnsweredByExecution() ? ['required', 'string', 'max:500'] : ['nullable', 'string', 'max:500'],
        ];

        return [...$rules, ...match ($type) {
            ReadingExerciseType::PredictOutput => [],
            ReadingExerciseType::TraceVariable => [
                'variable' => ['required', 'string', 'regex:/^\$?[A-Za-z_][A-Za-z0-9_]*$/'],
                'line_excerpt' => ['required', 'string'],
                'occurrence' => ['required', 'integer', 'min:1'],
            ],
            ReadingExerciseType::CountIterations => ['line_excerpt' => ['required', 'string']],
            ReadingExerciseType::WhichBranch => ['branch_excerpts' => ['required', 'array', 'min:2', 'max:4'], 'branch_excerpts.*' => ['required', 'string']],
            ReadingExerciseType::ExplainFunction, ReadingExerciseType::NameMismatch => [
                'reference_description' => ['required', 'string'],
                'sample_calls' => ['required', 'array', 'min:2', 'max:4'],
                'sample_calls.*' => ['required', 'string', 'max:500'],
            ],
        }];
    }
}
