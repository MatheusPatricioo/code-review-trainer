<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Data\CodeRunResult;
use App\Data\GeneratedReadingExercise;
use App\Data\ReadingExerciseSpecification;
use App\Enums\ReadingExerciseStatus;
use App\Enums\ReadingExerciseType;
use App\Models\ReadingExercise;

/**
 * Ready-made reading exercises for tests: a loop that sums numbers and a function with three branches.
 */
final class ReadingExamples
{
    public const string SUM_CODE = <<<'PHP'
        function sumAll(array $numbers): int
        {
            $total = 0;
            foreach ($numbers as $number) {
                $total += $number;
            }
            return $total;
        }
        PHP;

    public const string CLASSIFY_CODE = <<<'PHP'
        function classify(int $number): string
        {
            if ($number > 0) {
                return 'positive';
            } elseif ($number < 0) {
                return 'negative';
            }
            return 'zero';
        }
        PHP;

    public static function specification(ReadingExerciseType $type, int $stage = 2): ReadingExerciseSpecification
    {
        return new ReadingExerciseSpecification($type, 'loops_and_arrays', $stage);
    }

    /**
     * @return array<string, mixed>
     */
    public static function generatorPayload(ReadingExerciseType $type): array
    {
        $common = ['subject_name' => 'sumAll', 'code' => self::SUM_CODE, 'call_expression' => 'sumAll([1, 2, 3])'];

        return match ($type) {
            ReadingExerciseType::PredictOutput => $common,
            ReadingExerciseType::TraceVariable => [...$common, 'variable' => 'total', 'line_excerpt' => '$total += $number;', 'occurrence' => 2],
            ReadingExerciseType::CountIterations => [...$common, 'line_excerpt' => '$total += $number;'],
            ReadingExerciseType::WhichBranch => [
                'subject_name' => 'classify', 'code' => self::CLASSIFY_CODE, 'call_expression' => 'classify(-3)',
                'branch_excerpts' => ["return 'positive';", "return 'negative';", "return 'zero';"],
            ],
            ReadingExerciseType::ExplainFunction => [
                ...$common, 'call_expression' => null,
                'reference_description' => 'Adds all the numbers of the list and returns the sum (0 for an empty list).',
                'sample_calls' => ['sumAll([1, 2, 3])', 'sumAll([])'],
            ],
            ReadingExerciseType::NameMismatch => [
                ...$common, 'subject_name' => 'averageOf', 'code' => str_replace('sumAll', 'averageOf', self::SUM_CODE), 'call_expression' => null,
                'reference_description' => 'Returns the sum of the numbers, not their average.',
                'sample_calls' => ['averageOf([1, 2, 3])', 'averageOf([])'],
            ],
        };
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    public static function generated(ReadingExerciseType $type, array $overrides = []): GeneratedReadingExercise
    {
        $payload = [...self::generatorPayload($type), ...$overrides];

        return new GeneratedReadingExercise(
            $payload['subject_name'],
            $payload['code'],
            $payload['call_expression'] ?? null,
            'gemini/gemini-model',
            $payload['variable'] ?? null,
            $payload['line_excerpt'] ?? null,
            $payload['occurrence'] ?? null,
            $payload['branch_excerpts'] ?? [],
            $payload['reference_description'] ?? null,
            $payload['sample_calls'] ?? [],
        );
    }

    /**
     * What the code-runner prints for a traced program: the call result, then the trace after the program's own marker.
     *
     * @param  list<array{0: int, 1: array<string, string>}>  $steps  line and variables of each step
     */
    public static function tracedRunResult(string $program, string $resultExport, array $steps = []): CodeRunResult
    {
        preg_match('/__TRACE_[0-9a-f]{16}__/', $program, $marker);

        $trace = ['steps' => array_map(fn (array $step): array => [
            'line' => $step[0], 'function' => 'sumAll', 'depth' => 1, 'variables' => $step[1],
        ], $steps), 'truncated' => false];

        return new CodeRunResult(
            json_encode(['export' => $resultExport, 'json' => $resultExport], JSON_THROW_ON_ERROR).'
'.$marker[0].json_encode($trace, JSON_THROW_ON_ERROR),
            '',
            0,
            timedOut: false,
        );
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    public static function storedExercise(array $overrides = []): ReadingExercise
    {
        return ReadingExercise::query()->create([
            'type' => ReadingExerciseType::PredictOutput,
            'construct' => 'loops_and_arrays',
            'stage' => 1,
            'line_count' => 8,
            'function_name' => 'sumAll',
            'code' => self::SUM_CODE,
            'call_expression' => 'sumAll([1, 2, 3])',
            'question' => 'O que esta chamada retorna?',
            'expected_answer' => 'SECRET_ANSWER_6',
            'expected_json' => '6',
            'execution_trace' => ['steps' => [['line' => 3, 'function' => 'sumAll', 'depth' => 1, 'variables' => ['total' => 'SECRET_TRACE_0']]], 'truncated' => false],
            'status' => ReadingExerciseStatus::Ready,
            'generated_by' => 'gemini/gemini-model',
            ...$overrides,
        ]);
    }
}
