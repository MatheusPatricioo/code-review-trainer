<?php

declare(strict_types=1);

namespace App\Data;

/**
 * Every line a traced run went through, in order. It answers the reading questions
 * (how many times a line ran, a variable's value, which branch ran) and feeds the step-by-step view.
 */
final readonly class ExecutionTrace
{
    /**
     * @param  list<ExecutionStep>  $steps
     */
    public function __construct(
        public array $steps,
        public bool $truncated,
    ) {}

    public function timesExecuted(int $line): int
    {
        return count($this->stepsAt($line));
    }

    /**
     * The value of the variable after the given run (1 = first) of the line, or null when it does not exist.
     */
    public function valueAt(string $variable, int $line, int $occurrence): ?string
    {
        $step = $this->stepsAt($line)[$occurrence - 1] ?? null;

        return $step?->variables[ltrim($variable, '$')] ?? null;
    }

    /**
     * @param  list<int>  $lines
     * @return list<int>
     */
    public function executedLinesAmong(array $lines): array
    {
        return array_values(array_filter($lines, fn (int $line): bool => $this->timesExecuted($line) > 0));
    }

    /**
     * @return array{steps: list<array{line: int, function: string, depth: int, variables: array<string, string>}>, truncated: bool}
     */
    public function toArray(): array
    {
        return [
            'steps' => array_map(fn (ExecutionStep $step): array => [
                'line' => $step->line,
                'function' => $step->function,
                'depth' => $step->depth,
                'variables' => $step->variables,
            ], $this->steps),
            'truncated' => $this->truncated,
        ];
    }

    /**
     * @param  array{steps: list<array{line: int, function: string, depth: int, variables: array<string, string>}>, truncated: bool}  $trace
     */
    public static function fromArray(array $trace): self
    {
        return new self(
            array_map(fn (array $step): ExecutionStep => new ExecutionStep(
                (int) $step['line'],
                (string) $step['function'],
                (int) $step['depth'],
                array_map(strval(...), $step['variables']),
            ), $trace['steps']),
            (bool) $trace['truncated'],
        );
    }

    /**
     * @return list<ExecutionStep>
     */
    private function stepsAt(int $line): array
    {
        return array_values(array_filter($this->steps, fn (ExecutionStep $step): bool => $step->line === $line));
    }
}
