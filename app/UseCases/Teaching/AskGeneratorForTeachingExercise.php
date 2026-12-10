<?php

declare(strict_types=1);

namespace App\UseCases\Teaching;

use App\Data\ExerciseSlot;
use App\Data\GeneratedTeachingExercise;
use App\Data\LlmRequest;
use App\Enums\ExerciseType;
use App\Enums\LlmTask;
use App\Models\Lesson;
use App\Models\MistakeSummary;
use App\Services\Llm\JsonLlmService;
use App\Services\Llm\PromptLoader;
use LogicException;

/**
 * Asks the generator (API) for one exercise of the round, with the type and difficulty planned in PHP.
 */
final class AskGeneratorForTeachingExercise
{
    // Feature 12: the same exercise can be shown as blocks to put in order (Parsons).
    private const string BLOCKS_RULES = 'Also split "solution" into "blocks" for an exercise of putting blocks in order: 4 to 12 blocks '
        .'of 1 to 4 consecutive lines each, in the right order, WITHOUT the opening "<?php" line; joined with new lines they '
        .'must rebuild the solution exactly (same lines, same indentation; blank lines may be dropped). Write 1 or 2 '
        .'"distractor_blocks": a wrong version of one block ("replaces" is its index, from 0) that looks right but is the '
        .'mistake of the topic, so the code is wrong with it. "hint" is one sentence in Brazilian Portuguese that points to '
        .'the concept without giving the answer. "gap_lines" are the 1 to 3 line numbers of "solution" (counting from 1, '
        .'the "<?php" line is 1) of the key lines the trainee must write in a fill-the-gaps exercise: lines of code that '
        .'hold the concept of the topic (never blank lines, braces only or the opening tag), so the code fails without them. '
        .'"skeleton_code" is the same file as "solution" with only the signatures and the structure (classes, methods, '
        .'functions, their parameters and return types) and every body replaced by a "// Your code here." comment: valid '
        .'PHP that does not solve the exercise.';

    public function __construct(
        private readonly JsonLlmService $jsonLlmService,
        private readonly PromptLoader $promptLoader,
    ) {}

    public function execute(Lesson $lesson, MistakeSummary $summary, ExerciseSlot $slot): GeneratedTeachingExercise
    {
        $response = $this->jsonLlmService->request(
            new LlmRequest(
                LlmTask::GenerateTeachingExercise,
                $this->promptLoader->load('generate_teaching_exercise', [
                    'level' => $lesson->level,
                    'type_rules' => $this->typeRules($slot->type).($slot->type->isCode() ? "\n\n".self::BLOCKS_RULES : ''),
                    'format' => $this->format($slot->type),
                ]),
                "Topic: {$lesson->domain} / {$lesson->topic}\nType: {$slot->type->value}\nDifficulty: {$slot->difficulty} of 5\n\n"
                    ."What the trainee got wrong:\n- ".implode("\n- ", $summary->what_went_wrong)."\n\n"
                    ."Key concepts:\n- ".implode("\n- ", $summary->what_to_know),
            ),
            $this->rules($slot->type),
        );

        $payload = $response->payload;

        return new GeneratedTeachingExercise(
            $slot,
            trim($payload['statement']),
            $payload['starting_code'] ?? null,
            $payload['hidden_tests'] ?? null,
            $payload['solution'],
            $payload['fixed_code'] ?? null,
            $response->answeredBy(),
            array_values(array_map(strval(...), $payload['blocks'] ?? [])),
            array_values(array_map(fn (array $block): array => ['code' => (string) $block['code'], 'replaces' => (int) $block['replaces']], $payload['distractor_blocks'] ?? [])),
            isset($payload['hint']) ? trim((string) $payload['hint']) : null,
            array_values(array_map(intval(...), $payload['gap_lines'] ?? [])),
            $payload['skeleton_code'] ?? null,
        );
    }

    private const string BLOCKS_FORMAT = '"blocks": ["...", "..."], "distractor_blocks": [{"code": "...", "replaces": 1}], "hint": "...", "gap_lines": [5], "skeleton_code": "<?php ..."';

    private function typeRules(ExerciseType $type): string
    {
        return match ($type) {
            ExerciseType::FixCode => 'Type fix_code: "starting_code" has the mistake of the topic; "solution" is the same code fixed; '
                .'"hidden_tests" fail with starting_code and pass with solution.',
            ExerciseType::CompleteCode => 'Type complete_code: "starting_code" is valid PHP with the key part missing, marked with a '
                .'"// TODO: ..." comment (e.g. the validation, the transaction, the idempotency check); "solution" is the complete code; '
                .'"hidden_tests" fail with starting_code and pass with solution.',
            ExerciseType::WriteTest => 'Type write_test: "starting_code" has the bug of the topic; "fixed_code" is the same code fixed; '
                .'"solution" is a reference PHPUnit test class that FAILS with starting_code and PASSES with fixed_code. '
                .'The trainee writes such a test.',
            ExerciseType::Concept => 'Type concept: "statement" is one question about WHY (the reasoning, the risk, the trade-off); '
                .'"solution" is the expected answer in Brazilian Portuguese, with the key points the trainee must mention.',
            ExerciseType::Reading => throw new LogicException('Reading exercises come from the reading mode, not from this generator.'),
        };
    }

    private function format(ExerciseType $type): string
    {
        return match ($type) {
            ExerciseType::WriteTest => '{"statement": "...", "starting_code": "<?php ...", "fixed_code": "<?php ...", "solution": "<?php ...", '.self::BLOCKS_FORMAT.'}',
            ExerciseType::Concept => '{"statement": "...", "solution": "..."}',
            default => '{"statement": "...", "starting_code": "<?php ...", "hidden_tests": "<?php ...", "solution": "<?php ...", '.self::BLOCKS_FORMAT.'}',
        };
    }

    /**
     * @return array<string, list<string>>
     */
    private function rules(ExerciseType $type): array
    {
        $rules = [
            'statement' => ['required', 'string'],
            'solution' => ['required', 'string'],
        ];

        $blocks = [
            'blocks' => ['required', 'array', 'min:2'],
            'blocks.*' => ['required', 'string'],
            'distractor_blocks' => ['required', 'array', 'min:1', 'max:2'],
            'distractor_blocks.*.code' => ['required', 'string'],
            'distractor_blocks.*.replaces' => ['required', 'integer', 'min:0'],
            'hint' => ['required', 'string'],
            'gap_lines' => ['required', 'array', 'min:1', 'max:3'],
            'gap_lines.*' => ['required', 'integer', 'min:1', 'distinct'],
            'skeleton_code' => ['required', 'string'],
        ];

        return match ($type) {
            ExerciseType::WriteTest => [...$rules, ...$blocks, 'starting_code' => ['required', 'string'], 'fixed_code' => ['required', 'string']],
            ExerciseType::Concept => $rules,
            default => [...$rules, ...$blocks, 'starting_code' => ['required', 'string'], 'hidden_tests' => ['required', 'string']],
        };
    }
}
