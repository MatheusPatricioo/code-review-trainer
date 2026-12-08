<?php

declare(strict_types=1);

namespace App\UseCases\Teaching;

use App\Data\ExerciseVerdict;
use App\Data\GeneratedTeachingExercise;
use App\Data\LlmRequest;
use App\Enums\LlmTask;
use App\Models\Lesson;
use App\Services\Llm\JsonLlmService;
use App\Services\Llm\LlmModelResolver;
use App\Services\Llm\PromptLoader;

/**
 * The independent validator (another provider) checks the statement and the solution of a generated exercise.
 */
final class CheckTeachingExercise
{
    public function __construct(
        private readonly JsonLlmService $jsonLlmService,
        private readonly PromptLoader $promptLoader,
        private readonly LlmModelResolver $modelResolver,
    ) {}

    public function execute(Lesson $lesson, GeneratedTeachingExercise $exercise): ExerciseVerdict
    {
        // Resolved first: refuses (SameModelValidationException) before any call when the validator is the generator.
        $validator = $this->modelResolver->resolve(LlmTask::CheckTeachingExercise);

        $parts = [
            "Topic: {$lesson->domain} / {$lesson->topic} (level {$lesson->level})",
            "Type: {$exercise->slot->type->value}, difficulty {$exercise->slot->difficulty} of 5",
            "Statement:\n{$exercise->statement}",
        ];

        foreach (['Starting code' => $exercise->startingCode, 'Fixed code' => $exercise->fixedCode, 'Hidden tests' => $exercise->hiddenTests] as $label => $code) {
            if ($code !== null) {
                $parts[] = "{$label}:\n{$code}";
            }
        }

        $parts[] = "Solution:\n{$exercise->solution}";

        $payload = $this->jsonLlmService->request(
            new LlmRequest(LlmTask::CheckTeachingExercise, $this->promptLoader->load('check_teaching_exercise', []), implode("\n\n", $parts)),
            [
                'approved' => ['required', 'boolean'],
                'problems' => ['present', 'nullable', 'string'],
            ],
        )->payload;

        return new ExerciseVerdict((bool) $payload['approved'], trim((string) $payload['problems']), "{$validator->provider}/{$validator->model}");
    }
}
