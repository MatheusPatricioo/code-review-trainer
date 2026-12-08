<?php

declare(strict_types=1);

namespace App\UseCases\Reading;

use App\Contracts\CodeRunner;
use App\Data\CodeRunResult;
use App\Data\GeneratedReadingExercise;
use App\Data\ReadingExerciseDraft;
use App\Data\ReadingExerciseSpecification;
use App\Data\SampleRun;
use App\Exceptions\AmbiguousReadingExerciseException;
use App\Exceptions\InvalidGeneratedContentException;
use App\Exceptions\InvalidProgramOutputException;
use App\Exceptions\UninstrumentableCodeException;
use App\Models\ReadingExercise;
use App\Repositories\ReadingExerciseRepository;
use App\Services\Reading\ExecutionAnswerResolver;
use App\Services\Reading\GeneratedReadingExerciseParser;
use App\Services\Reading\ReadingProgram;
use App\Services\Reading\TracedProgramBuilder;
use Illuminate\Support\Facades\Log;

/**
 * One generation attempt (spec, section 4.0): the generator writes, PHP checks, the code-runner gives the answer
 * (execution types) or the validator checks the description against real outputs (explanation types).
 * The exercise is saved ready or rejected with the reason; invalid JSON from the generator throws instead.
 */
final class GenerateReadingExercise
{
    public function __construct(
        private readonly AskGeneratorForReadingExercise $askGenerator,
        private readonly GeneratedReadingExerciseParser $parser,
        private readonly TracedProgramBuilder $tracedProgramBuilder,
        private readonly ReadingProgram $readingProgram,
        private readonly ExecutionAnswerResolver $answerResolver,
        private readonly CheckReadingExerciseDescription $checkDescription,
        private readonly CodeRunner $codeRunner,
        private readonly ReadingExerciseRepository $repository,
    ) {}

    public function execute(ReadingExerciseSpecification $specification): ReadingExercise
    {
        $generated = $this->askGenerator->execute($specification);

        try {
            $draft = $this->parser->parse($specification, $generated);
        } catch (InvalidGeneratedContentException $exception) {
            return $this->reject($specification, $generated, $exception->getMessage());
        }

        return $specification->type->isAnsweredByExecution()
            ? $this->withExecutionAnswer($specification, $generated, $draft)
            : $this->withCheckedDescription($specification, $generated, $draft);
    }

    private function withExecutionAnswer(ReadingExerciseSpecification $specification, GeneratedReadingExercise $generated, ReadingExerciseDraft $draft): ReadingExercise
    {
        try {
            $program = $this->tracedProgramBuilder->build($draft->code, (string) $draft->callExpression);
        } catch (UninstrumentableCodeException $exception) {
            return $this->reject($specification, $generated, $exception->getMessage(), $draft);
        }

        $result = $this->codeRunner->run($program->code);

        if (! $result->succeeded()) {
            return $this->reject($specification, $generated, $this->runProblem($result), $draft);
        }

        try {
            $run = $this->tracedProgramBuilder->parseOutput($result->output, $program);
            $answer = $this->answerResolver->resolve($specification->type, $draft->details, $run);
        } catch (InvalidProgramOutputException|AmbiguousReadingExerciseException $exception) {
            return $this->reject($specification, $generated, $exception->getMessage(), $draft);
        }

        return $this->repository->createWithExecutionAnswer($specification, $draft, $generated->generatedBy, $answer, $run->trace);
    }

    private function withCheckedDescription(ReadingExerciseSpecification $specification, GeneratedReadingExercise $generated, ReadingExerciseDraft $draft): ReadingExercise
    {
        $sampleRuns = [];

        foreach ($draft->sampleCalls as $call) {
            $result = $this->codeRunner->run($this->readingProgram->build($draft->code, $call));

            if (! $result->succeeded()) {
                return $this->reject($specification, $generated, "Sample {$call}: ".$this->runProblem($result), $draft);
            }

            try {
                $sampleRuns[] = new SampleRun($call, $this->readingProgram->parseOutput($result->output)->export);
            } catch (InvalidProgramOutputException $exception) {
                return $this->reject($specification, $generated, $exception->getMessage(), $draft);
            }
        }

        $verdict = $this->checkDescription->execute($draft, $sampleRuns);

        $problem = match (true) {
            ! $verdict->descriptionIsAccurate => 'The validator found the description inaccurate: '.$verdict->problems,
            $specification->type->needsMisleadingName() && $verdict->nameMatchesBehavior => "The name \"{$draft->subjectName}\" is not misleading: it matches the behavior.",
            default => null,
        };

        if ($problem !== null) {
            return $this->reject($specification, $generated, $problem, $draft, $verdict->checkedBy);
        }

        return $this->repository->createWithCheckedDescription($specification, $draft, $generated->generatedBy, $sampleRuns, $verdict->checkedBy);
    }

    private function runProblem(CodeRunResult $result): string
    {
        return $result->timedOut
            ? 'The code went over the time limit.'
            : 'The code failed to run: '.mb_substr($result->errorOutput, 0, 500);
    }

    private function reject(
        ReadingExerciseSpecification $specification,
        GeneratedReadingExercise $generated,
        string $reason,
        ?ReadingExerciseDraft $draft = null,
        ?string $validatedBy = null,
    ): ReadingExercise {
        Log::info('Generated reading exercise rejected.', ['type' => $specification->type->value, 'reason' => $reason]);

        return $this->repository->createRejected($specification, $generated, $reason, $draft, $validatedBy);
    }
}
