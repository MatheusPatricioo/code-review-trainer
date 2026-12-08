<?php

declare(strict_types=1);

namespace App\Services\Reading;

use App\Data\ExecutedValue;
use App\Data\ReadingQuestionDetails;
use App\Data\TracedRun;
use App\Enums\ReadingExerciseType;
use App\Exceptions\AmbiguousReadingExerciseException;
use LogicException;

/**
 * Takes the right answer of an execution exercise from the real run: the result or the trace, never the LLM.
 */
final class ExecutionAnswerResolver
{
    public function resolve(ReadingExerciseType $type, ReadingQuestionDetails $details, TracedRun $run): ExecutedValue
    {
        return match ($type) {
            ReadingExerciseType::PredictOutput => $run->result,
            ReadingExerciseType::TraceVariable => $this->variableValue($details, $run),
            ReadingExerciseType::CountIterations => $this->executionCount($details, $run),
            ReadingExerciseType::WhichBranch => $this->executedBranch($details, $run),
            ReadingExerciseType::ExplainFunction, ReadingExerciseType::NameMismatch => throw new LogicException("A {$type->value} exercise has no answer from the run."),
        };
    }

    private function variableValue(ReadingQuestionDetails $details, TracedRun $run): ExecutedValue
    {
        $value = $run->trace->valueAt((string) $details->variable, (int) $details->line, (int) $details->occurrence);

        if ($value === null) {
            throw new AmbiguousReadingExerciseException(
                "\${$details->variable} has no value after run {$details->occurrence} of line {$details->line}.",
            );
        }

        return new ExecutedValue($value, '');
    }

    private function executionCount(ReadingQuestionDetails $details, TracedRun $run): ExecutedValue
    {
        if ($run->trace->truncated) {
            throw new AmbiguousReadingExerciseException('The trace was cut, so the line count is unknown.');
        }

        $count = (string) $run->trace->timesExecuted((int) $details->line);

        return new ExecutedValue($count, $count);
    }

    private function executedBranch(ReadingQuestionDetails $details, TracedRun $run): ExecutedValue
    {
        $executed = $run->trace->executedLinesAmong($details->candidateLines);

        if (count($executed) !== 1) {
            throw new AmbiguousReadingExerciseException(sprintf(
                'Exactly one candidate line must run; these ran: [%s].',
                implode(', ', $executed),
            ));
        }

        return new ExecutedValue((string) $executed[0], (string) $executed[0]);
    }
}
