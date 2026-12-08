<?php

declare(strict_types=1);

namespace App\UseCases\Reading;

use App\Data\DescriptionVerdict;
use App\Data\LlmRequest;
use App\Data\ReadingExerciseDraft;
use App\Data\SampleRun;
use App\Enums\LlmTask;
use App\Services\Llm\JsonLlmService;
use App\Services\Llm\LlmModelResolver;
use App\Services\Llm\PromptLoader;

/**
 * Who writes does not check: the independent validator compares the generator's description with the real outputs.
 */
final class CheckReadingExerciseDescription
{
    public function __construct(
        private readonly JsonLlmService $jsonLlmService,
        private readonly PromptLoader $promptLoader,
        private readonly LlmModelResolver $modelResolver,
    ) {}

    /**
     * @param  list<SampleRun>  $sampleRuns
     */
    public function execute(ReadingExerciseDraft $draft, array $sampleRuns): DescriptionVerdict
    {
        // Resolved first: refuses (SameModelValidationException) before any call when the validator is the generator.
        $validator = $this->modelResolver->resolve(LlmTask::CheckFunctionDescription);

        $runs = implode("\n", array_map(fn (SampleRun $run): string => "- {$run->call} returned {$run->result}", $sampleRuns));

        $payload = $this->jsonLlmService->request(
            new LlmRequest(
                LlmTask::CheckFunctionDescription,
                $this->promptLoader->load('check_function_description', ['subject_name' => $draft->subjectName]),
                "Code:\n{$draft->code}\n\nReal outputs:\n{$runs}\n\nReference description:\n{$draft->referenceDescription}",
            ),
            [
                'description_is_accurate' => ['required', 'boolean'],
                'name_matches_behavior' => ['required', 'boolean'],
                'problems' => ['present', 'nullable', 'string'],
            ],
        )->payload;

        return new DescriptionVerdict(
            (bool) $payload['description_is_accurate'],
            (bool) $payload['name_matches_behavior'],
            trim((string) $payload['problems']),
            "{$validator->provider}/{$validator->model}",
        );
    }
}
