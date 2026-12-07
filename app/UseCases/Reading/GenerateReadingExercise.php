<?php

declare(strict_types=1);

namespace App\UseCases\Reading;

use App\Contracts\CodeRunner;
use App\Data\GeneratedReadingExercise;
use App\Data\LlmRequest;
use App\Enums\LlmTask;
use App\Exceptions\ExerciseGenerationFailedException;
use App\Exceptions\InvalidProgramOutputException;
use App\Models\ReadingExercise;
use App\Repositories\ReadingExerciseRepository;
use App\Services\Llm\JsonLlmService;
use App\Services\Llm\LlmModelResolver;
use App\Services\Llm\PromptLoader;
use App\Services\Reading\ReadingProgram;
use Illuminate\Support\Arr;

/**
 * Asks the generator for a function and a call, then runs it: the right answer always comes from the run.
 */
final class GenerateReadingExercise
{
    public function __construct(
        private readonly JsonLlmService $jsonLlmService,
        private readonly PromptLoader $promptLoader,
        private readonly LlmModelResolver $modelResolver,
        private readonly CodeRunner $codeRunner,
        private readonly ReadingProgram $readingProgram,
        private readonly ReadingExerciseRepository $repository,
    ) {}

    public function execute(): ReadingExercise
    {
        $maxAttempts = (int) config('reading.max_generation_attempts');
        $lastProblem = '';

        for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
            $exercise = $this->askForExercise();
            $lineCount = $this->countLines($exercise->functionCode);

            if ($lineCount < config('reading.min_lines') || $lineCount > config('reading.max_lines')) {
                $lastProblem = "The function has {$lineCount} lines.";

                continue;
            }

            $runResult = $this->codeRunner->run($this->readingProgram->build($exercise->functionCode, $exercise->callExpression));

            if (! $runResult->succeeded()) {
                $lastProblem = 'The code failed to run: '.mb_substr($runResult->errorOutput, 0, 300);

                continue;
            }

            try {
                $expectedValue = $this->readingProgram->parseOutput($runResult->output);
            } catch (InvalidProgramOutputException $exception) {
                $lastProblem = $exception->getMessage();

                continue;
            }

            $model = $this->modelResolver->resolve(LlmTask::GenerateReadingExercise);

            return $this->repository->create($exercise, $expectedValue, "{$model->provider}/{$model->model}");
        }

        throw ExerciseGenerationFailedException::afterAttempts('reading exercise', $maxAttempts, $lastProblem);
    }

    private function askForExercise(): GeneratedReadingExercise
    {
        $construct = (string) Arr::random(config('reading.constructs'));

        $systemPrompt = $this->promptLoader->load('reading_exercise', [
            'construct' => $construct,
            'min_lines' => (int) config('reading.min_lines'),
            'max_lines' => (int) config('reading.max_lines'),
        ]);

        $payload = $this->jsonLlmService->request(
            new LlmRequest(LlmTask::GenerateReadingExercise, $systemPrompt, 'Write the exercise now.'),
            [
                'function_code' => ['required', 'string'],
                'call_expression' => ['required', 'string', 'max:500'],
            ],
        );

        return new GeneratedReadingExercise($construct, trim($payload['function_code']), trim($payload['call_expression']));
    }

    private function countLines(string $code): int
    {
        return count(array_filter(explode("\n", $code), fn (string $line): bool => trim($line) !== ''));
    }
}
