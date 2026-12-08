<?php

declare(strict_types=1);

namespace App\UseCases\Reading;

use App\Data\LlmRequest;
use App\Enums\LlmTask;
use App\Enums\ReadingExerciseType;
use App\Models\ReadingAttempt;
use App\Repositories\ReadingExerciseRepository;
use App\Services\Llm\JsonLlmService;
use App\Services\Llm\PromptLoader;

/**
 * The local model grades my explanation against the real behavior (spec, section 9.1); PHP decides right or wrong
 * from the score and the pass score in config/reading.php.
 */
final class EvaluateReadingExplanation
{
    public function __construct(
        private readonly JsonLlmService $jsonLlmService,
        private readonly PromptLoader $promptLoader,
        private readonly ReadingExerciseRepository $repository,
    ) {}

    public function execute(ReadingAttempt $attempt): void
    {
        $exercise = $attempt->exercise;

        $runs = implode("\n", array_map(
            fn (array $run): string => "- {$run['call']} returned {$run['result']}",
            $exercise->sample_runs ?? [],
        ));

        $response = $this->jsonLlmService->request(
            new LlmRequest(
                LlmTask::CorrectReadingExplanation,
                $this->promptLoader->load('correct_reading_explanation', [
                    'subject_name' => $exercise->function_name,
                    'question_focus' => $exercise->type === ReadingExerciseType::NameMismatch
                        ? 'The question was: does the name describe what the code does, and if not, what does it really do? '
                            .'A good answer says the name is misleading AND what the code really does.'
                        : 'The question was: explain in your own words what this code does.',
                ]),
                "Code:\n{$exercise->code}\n\nReal outputs:\n{$runs}\n\nReference description:\n{$exercise->reference_description}"
                    ."\n\nTrainee's answer:\n{$attempt->answer}",
            ),
            [
                'score' => ['required', 'numeric', 'min:0', 'max:10'],
                'feedback' => ['required', 'string'],
            ],
        );

        $this->repository->markExplanationEvaluated(
            $attempt,
            round((float) $response->payload['score'], 1),
            trim($response->payload['feedback']),
            $response->answeredBy(),
        );
    }
}
