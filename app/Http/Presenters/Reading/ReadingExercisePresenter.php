<?php

declare(strict_types=1);

namespace App\Http\Presenters\Reading;

use App\Data\ExecutionStep;
use App\Data\ExecutionTrace;
use App\Data\ReadingQuestionDetails;
use App\Enums\ReadingAttemptStatus;
use App\Enums\ReadingExerciseType;
use App\Models\ReadingAttempt;
use App\Models\ReadingExamAttempt;
use App\Models\ReadingExercise;

/**
 * The props of a reading exercise. Before I answer: only the code and the question. The right answer, the step-by-step
 * of the real run and the reference description only go in the "result", after the answer.
 */
final class ReadingExercisePresenter
{
    /**
     * @param  array{answered: int, size: int}|null  $warmUp
     * @return array<string, mixed>
     */
    public function present(ReadingExercise $exercise, ?array $warmUp, ?int $warmUpFinished, ?ReadingExamAttempt $readingExam): array
    {
        $details = ReadingQuestionDetails::fromArray($exercise->question_details);
        // The lines the question points at (never the answer).
        $highlightedLines = array_values(array_filter([$details->line, ...$details->candidateLines]));

        return [
            'exercise' => [
                'id' => $exercise->id,
                'type' => $exercise->type->label(),
                'construct' => (string) config('reading.constructs.'.$exercise->construct, $exercise->construct),
                'stage' => $exercise->stage,
                'code' => $exercise->code,
                'highlightedLines' => $highlightedLines,
                'callExpression' => $exercise->type->isAnsweredByExecution() ? $exercise->call_expression : null,
                'question' => $exercise->question,
                'answerKind' => $this->answerKind($exercise->type),
                'choices' => array_map(fn (int $line): array => [
                    'line' => $line,
                    'code' => $this->codeLine($exercise, $line),
                ], $exercise->type === ReadingExerciseType::WhichBranch ? $details->candidateLines : []),
            ],
            'answerUrl' => route('reading.answer', $exercise),
            'nextUrl' => route('reading.store'),
            'idleLimitSeconds' => (int) config('review.idle_limit_seconds'),
            'warmUp' => $warmUp,
            'warmUpFinished' => $warmUpFinished,
            'examUrl' => $readingExam === null ? null : route('reading.exams.show', $readingExam),
            'result' => $exercise->attempt === null ? null : $this->result($exercise, $exercise->attempt, $highlightedLines),
        ];
    }

    private function answerKind(ReadingExerciseType $type): string
    {
        return match (true) {
            $type === ReadingExerciseType::WhichBranch => 'choice',
            $type->isExplanation() => 'text',
            default => 'value',
        };
    }

    /**
     * @param  list<int>  $highlightedLines
     * @return array<string, mixed>
     */
    private function result(ReadingExercise $exercise, ReadingAttempt $attempt, array $highlightedLines): array
    {
        $evaluated = $attempt->status === ReadingAttemptStatus::Evaluated;
        $trace = $exercise->executionTrace();

        return [
            'status' => $attempt->status->value,
            'isCorrect' => (bool) $attempt->is_correct,
            'score' => $attempt->score === null ? null : number_format((float) $attempt->score, 1, ',', ''),
            'answer' => $attempt->answer,
            'feedback' => $attempt->feedback,
            'evaluationError' => $attempt->evaluation_error,
            'evaluateAgainUrl' => $attempt->status === ReadingAttemptStatus::EvaluationFailed ? route('reading.evaluate-again', $exercise) : null,
            'expectedAnswer' => $exercise->type->isAnsweredByExecution() ? $exercise->expected_answer : null,
            // Explanations: what the code really does, once the correction is over.
            'explanation' => $exercise->type->isExplanation() && $attempt->status !== ReadingAttemptStatus::Evaluating ? [
                'referenceDescription' => $exercise->reference_description,
                'sampleRuns' => array_map(fn (array $run): string => "{$run['call']} → {$run['result']}", $exercise->sample_runs ?? []),
            ] : null,
            'trace' => $exercise->type->isAnsweredByExecution() && $trace !== null && $evaluated
                ? $this->trace($exercise, $trace, $highlightedLines, open: ! $attempt->is_correct)
                : null,
            'generatedBy' => $exercise->generated_by,
            'validatedBy' => $exercise->validated_by,
        ];
    }

    /**
     * The step-by-step of the real run (from the code-runner trace): open after a wrong answer, folded after a right one.
     *
     * @param  list<int>  $highlightedLines
     * @return array{open: bool, truncated: bool, steps: list<array{number: int, line: int, depth: int, code: string, highlighted: bool, variables: list<string>}>}
     */
    private function trace(ReadingExercise $exercise, ExecutionTrace $trace, array $highlightedLines, bool $open): array
    {
        return [
            'open' => $open,
            'truncated' => $trace->truncated,
            'steps' => array_map(fn (ExecutionStep $step, int $index): array => [
                'number' => $index + 1,
                'line' => $step->line,
                'depth' => $step->depth,
                'code' => $this->codeLine($exercise, $step->line),
                'highlighted' => in_array($step->line, $highlightedLines, true),
                'variables' => array_map(fn (string $name, string $value): string => "\${$name} = {$value}", array_keys($step->variables), array_values($step->variables)),
            ], $trace->steps, array_keys($trace->steps)),
        ];
    }

    private function codeLine(ReadingExercise $exercise, int $line): string
    {
        return trim(explode("\n", $exercise->code)[$line - 1] ?? '');
    }
}
