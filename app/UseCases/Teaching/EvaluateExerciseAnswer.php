<?php

declare(strict_types=1);

namespace App\UseCases\Teaching;

use App\Events\ExerciseAnswered;
use App\Data\LlmRequest;
use App\Enums\ExerciseType;
use App\Enums\LlmTask;
use App\Models\Exercise;
use App\Repositories\ExerciseRepository;
use App\Services\Llm\JsonLlmService;
use App\Services\Llm\PromptLoader;

/**
 * The correction of an answer that passed the automatic check (or a concept answer). The model judges in language;
 * PHP decides: right when it solves the problem and creates no other one. "Not clean" only goes to the feedback.
 */
final class EvaluateExerciseAnswer
{
    public function __construct(
        private readonly JsonLlmService $jsonLlmService,
        private readonly PromptLoader $promptLoader,
        private readonly ExerciseRepository $exercises,
    ) {}

    public function execute(Exercise $exercise): void
    {
        $lesson = $exercise->lesson;

        $parts = [
            "Topic: {$lesson->domain} / {$lesson->topic} (level {$lesson->level}). Type: {$exercise->type->value}.",
            "Statement:\n{$exercise->statement}",
        ];

        if ($exercise->starting_code !== null) {
            $parts[] = ($exercise->type === ExerciseType::WriteTest ? "Buggy code under test:\n" : "Starting code:\n").$exercise->starting_code;
        }

        $parts[] = "Reference solution:\n{$exercise->solution}";

        if ($exercise->check_result !== null) {
            $parts[] = 'Automatic check: '.$exercise->check_result['message'];
        }

        $parts[] = "Trainee's answer:\n{$exercise->answer}";

        $response = $this->jsonLlmService->request(
            new LlmRequest(
                LlmTask::CorrectExercise,
                $this->promptLoader->load('correct_exercise', ['type_focus' => $this->typeFocus($exercise->type)]),
                implode("\n\n", $parts),
            ),
            [
                'solves_problem' => ['required', 'boolean'],
                'creates_new_problem' => ['required', 'boolean'],
                'is_clean' => ['required', 'boolean'],
                'feedback' => ['required', 'string'],
            ],
        );

        $payload = $response->payload;

        $this->exercises->markEvaluated(
            $exercise,
            (bool) $payload['solves_problem'] && ! (bool) $payload['creates_new_problem'],
            trim($payload['feedback']),
            $response->answeredBy(),
        );

        ExerciseAnswered::dispatch($exercise->refresh());
    }

    private function typeFocus(ExerciseType $type): string
    {
        return match ($type) {
            ExerciseType::Concept => 'It is a concept question answered in text: "solves_problem" means the answer is correct and covers '
                .'the key points of the reference answer; "creates_new_problem" means it states something wrong; "is_clean" means it is clear.',
            ExerciseType::WriteTest => 'The trainee wrote a PHPUnit test. The automatic check already proved it fails with the buggy code and '
                .'passes with the fixed one. Judge whether it tests the right behavior (not a coincidence) and is a good test.',
            default => 'The trainee wrote code. The automatic check already proved it passes the hidden tests. Judge what the tests may not see.',
        };
    }
}
