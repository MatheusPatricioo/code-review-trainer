<?php

declare(strict_types=1);

namespace App\Services\Reading;

use App\Data\ExecutionTrace;
use App\Data\TracedProgram;
use App\Data\TracedRun;
use App\Exceptions\InvalidProgramOutputException;
use JsonException;

/**
 * Builds a reading program that also records every line it runs, and splits what it printed
 * into the call result and the execution trace.
 */
final class TracedProgramBuilder
{
    public function __construct(
        private readonly CodeInstrumenter $instrumenter,
        private readonly ReadingProgram $readingProgram,
    ) {}

    public function build(string $functionCode, string $callExpression): TracedProgram
    {
        $functionCode = (string) preg_replace('/^\s*<\?php\s*/', '', $functionCode);
        $marker = '__TRACE_'.bin2hex(random_bytes(8)).'__';

        $code = $this->readingProgram->build(
            $this->recorder($marker, (int) config('reading.max_trace_steps'))."\n\n".$this->instrumenter->instrument($functionCode),
            $callExpression,
        );

        return new TracedProgram($code, $marker);
    }

    public function parseOutput(string $output, TracedProgram $program): TracedRun
    {
        $markerPosition = strrpos($output, $program->traceMarker);

        if ($markerPosition === false) {
            throw InvalidProgramOutputException::from($output);
        }

        try {
            $trace = json_decode(substr($output, $markerPosition + strlen($program->traceMarker)), true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw InvalidProgramOutputException::from($output);
        }

        return new TracedRun(
            $this->readingProgram->parseOutput(substr($output, 0, $markerPosition)),
            ExecutionTrace::fromArray($trace),
        );
    }

    /**
     * The code that collects the steps during the run and prints them, after the marker, when the program ends.
     */
    private function recorder(string $marker, int $maxSteps): string
    {
        return <<<PHP
            final class __TraceRecorder
            {
                /** @var list<array{line: int, function: string, depth: int, variables: array<string, string>}> */
                private static array \$steps = [];

                private static bool \$truncated = false;

                public static function step(int \$line, string \$function, array \$variables): void
                {
                    if (count(self::\$steps) >= {$maxSteps}) {
                        self::\$truncated = true;

                        return;
                    }

                    self::\$steps[] = [
                        'line' => \$line,
                        'function' => \$function,
                        'depth' => count(debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS)) - 1,
                        'variables' => array_map(fn (mixed \$value): string => self::write(\$value, 0), \$variables),
                    ];
                }

                public static function print(): void
                {
                    echo "\\n{$marker}", json_encode(
                        ['steps' => self::\$steps, 'truncated' => self::\$truncated],
                        JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR,
                    );
                }

                private static function write(mixed \$value, int \$depth): string
                {
                    if (\$value instanceof Closure) {
                        return 'Closure';
                    }

                    if (is_object(\$value)) {
                        return \$depth >= 2 ? \$value::class.' {...}' : \$value::class.' {'.self::writeProperties(\$value, \$depth).'}';
                    }

                    if (is_array(\$value)) {
                        return \$depth >= 3 ? '[...]' : '['.self::writeItems(\$value, \$depth).']';
                    }

                    return is_resource(\$value) ? 'resource' : var_export(\$value, true);
                }

                private static function writeItems(array \$items, int \$depth): string
                {
                    \$written = [];

                    foreach (\$items as \$key => \$item) {
                        \$prefix = array_is_list(\$items) ? '' : var_export(\$key, true).' => ';
                        \$written[] = \$prefix.self::write(\$item, \$depth + 1);
                    }

                    return implode(', ', \$written);
                }

                private static function writeProperties(object \$object, int \$depth): string
                {
                    \$written = [];

                    foreach ((array) \$object as \$name => \$property) {
                        // Private and protected names come prefixed with "\\0Class\\0" or "\\0*\\0".
                        \$written[] = substr((string) strrchr("\\0".\$name, "\\0"), 1).': '.self::write(\$property, \$depth + 1);
                    }

                    return implode(', ', \$written);
                }
            }

            register_shutdown_function([__TraceRecorder::class, 'print']);
            PHP;
    }
}
