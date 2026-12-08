<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * The kinds of reading exercise (spec, section 4.0).
 */
enum ReadingExerciseType: string
{
    case PredictOutput = 'predict_output';
    case TraceVariable = 'trace_variable';
    case CountIterations = 'count_iterations';
    case WhichBranch = 'which_branch';
    case ExplainFunction = 'explain_function';
    case NameMismatch = 'name_mismatch';

    /**
     * The right answer comes from running the code in the code-runner, never from the LLM.
     */
    public function isAnsweredByExecution(): bool
    {
        return ! $this->isExplanation();
    }

    /**
     * I answer with my own words, compared with the real behavior (never with the function name).
     */
    public function isExplanation(): bool
    {
        return $this === self::ExplainFunction || $this === self::NameMismatch;
    }

    /**
     * The function comes with a name that tells nothing (e.g. functionA), so I must read the body.
     */
    public function needsNeutralName(): bool
    {
        return $this === self::ExplainFunction;
    }

    /**
     * The function comes with a name that does not match what the body does.
     */
    public function needsMisleadingName(): bool
    {
        return $this === self::NameMismatch;
    }
}
