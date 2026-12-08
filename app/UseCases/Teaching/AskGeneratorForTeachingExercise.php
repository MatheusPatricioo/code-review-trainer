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
                    'type_rules' => $this->typeRules($slot->type),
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
        );
    }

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
            ExerciseType::WriteTest => '{"statement": "...", "starting_code": "<?php ...", "fixed_code": "<?php ...", "solution": "<?php ..."}',
            ExerciseType::Concept => '{"statement": "...", "solution": "..."}',
            default => '{"statement": "...", "starting_code": "<?php ...", "hidden_tests": "<?php ...", "solution": "<?php ..."}',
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

        return match ($type) {
            ExerciseType::WriteTest => [...$rules, 'starting_code' => ['required', 'string'], 'fixed_code' => ['required', 'string']],
            ExerciseType::Concept => $rules,
            default => [...$rules, 'starting_code' => ['required', 'string'], 'hidden_tests' => ['required', 'string']],
        };
    }
}
