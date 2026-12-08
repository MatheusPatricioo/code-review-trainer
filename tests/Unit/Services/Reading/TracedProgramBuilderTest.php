<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Reading;

use App\Data\ExecutionStep;
use App\Data\TracedRun;
use App\Exceptions\InvalidProgramOutputException;
use App\Exceptions\UninstrumentableCodeException;
use App\Services\Reading\TracedProgramBuilder;
use Tests\Support\RunsTrustedPhpLocally;
use Tests\TestCase;

class TracedProgramBuilderTest extends TestCase
{
    use RunsTrustedPhpLocally;

    private TracedProgramBuilder $builder;

    protected function setUp(): void
    {
        parent::setUp();

        config(['reading.max_trace_steps' => 50]);

        $this->builder = $this->app->make(TracedProgramBuilder::class);
    }

    public function test_it_returns_the_value_of_the_call(): void
    {
        $run = $this->trace($this->sumFunction(), 'sumAll([1, 2, 3])');

        $this->assertSame('6', $run->result->export);
    }

    public function test_it_records_the_executed_lines_in_order_with_the_original_line_numbers(): void
    {
        $run = $this->trace($this->sumFunction(), 'sumAll([1, 2])');

        $this->assertSame([3, 4, 5, 5, 7], $this->lines($run));
    }

    public function test_it_records_the_variables_after_a_simple_line_runs(): void
    {
        $run = $this->trace($this->sumFunction(), 'sumAll([1, 2, 3])');

        $this->assertSame('3', $run->trace->valueAt('total', line: 5, occurrence: 2));
    }

    public function test_it_counts_the_runs_of_a_loop_body(): void
    {
        $run = $this->trace($this->sumFunction(), 'sumAll([4, 5, 6, 7])');

        $this->assertSame(4, $run->trace->timesExecuted(5));
    }

    public function test_it_records_a_return_line_before_returning(): void
    {
        $run = $this->trace($this->sumFunction(), 'sumAll([])');

        $this->assertSame(1, $run->trace->timesExecuted(7));
    }

    public function test_it_records_only_the_branch_that_ran(): void
    {
        $run = $this->trace($this->classifyFunction(), 'classify(-3)');

        $this->assertSame([6], $run->trace->executedLinesAmong([4, 6, 8]));
    }

    public function test_it_uses_the_first_line_of_a_statement_that_spans_several_lines(): void
    {
        $code = <<<'PHP'
            function pairs(): array
            {
                $result = [
                    'a' => 1,
                ];
                return $result;
            }
            PHP;

        $run = $this->trace($code, 'pairs()');

        $this->assertSame([3, 6], $this->lines($run));
    }

    public function test_it_records_the_call_depth_of_a_recursion(): void
    {
        $code = <<<'PHP'
            function countDown(int $number): int
            {
                if ($number === 0) {
                    return 0;
                }
                return countDown($number - 1);
            }
            PHP;

        $run = $this->trace($code, 'countDown(2)');

        $this->assertSame([1, 1, 2, 2, 3, 3], array_map(fn (ExecutionStep $step): int => $step->depth, $run->trace->steps));
    }

    public function test_it_records_the_function_each_line_belongs_to(): void
    {
        $code = <<<'PHP'
            function applyTwice(int $number): int
            {
                $double = function (int $value): int {
                    return $value * 2;
                };
                return $double($double($number));
            }
            PHP;

        $run = $this->trace($code, 'applyTwice(3)');

        $this->assertSame(['applyTwice', 'applyTwice', '{closure}', '{closure}'], array_map(fn (ExecutionStep $step): string => $step->function, $run->trace->steps));
    }

    public function test_it_traces_the_methods_of_a_class(): void
    {
        $code = <<<'PHP'
            final class Counter
            {
                private int $count = 0;

                public function add(int $amount): int
                {
                    $this->count += $amount;
                    return $this->count;
                }
            }
            PHP;

        $run = $this->trace($code, '(new Counter())->add(5)');

        $this->assertSame([7, 8], $this->lines($run));
        $this->assertSame('5', $run->result->export);
    }

    public function test_it_writes_arrays_in_short_syntax(): void
    {
        $code = <<<'PHP'
            function build(): array
            {
                $items = ['a' => [1, 2], 'b' => null];
                return $items;
            }
            PHP;

        $run = $this->trace($code, 'build()');

        $this->assertSame("['a' => [1, 2], 'b' => NULL]", $run->trace->valueAt('items', line: 3, occurrence: 1));
    }

    public function test_it_writes_objects_with_their_class_and_properties(): void
    {
        $code = <<<'PHP'
            function makePoint(): int
            {
                $point = new stdClass();
                $point->x = 1;
                return 1;
            }
            PHP;

        $run = $this->trace($code, 'makePoint()');

        $this->assertSame('stdClass {x: 1}', $run->trace->valueAt('point', line: 4, occurrence: 1));
    }

    public function test_it_writes_closures_as_closure(): void
    {
        $code = <<<'PHP'
            function makeAdder(): int
            {
                $add = fn (int $value): int => $value + 1;
                return $add(1);
            }
            PHP;

        $run = $this->trace($code, 'makeAdder()');

        $this->assertSame('Closure', $run->trace->valueAt('add', line: 3, occurrence: 1));
    }

    public function test_it_stops_recording_above_the_step_limit(): void
    {
        $run = $this->trace($this->sumFunction(), 'sumAll(range(1, 100))');

        $this->assertCount(50, $run->trace->steps);
        $this->assertTrue($run->trace->truncated);
        $this->assertSame('5050', $run->result->export);
    }

    public function test_it_refuses_code_that_does_not_parse(): void
    {
        $this->expectException(UninstrumentableCodeException::class);

        $this->builder->build('function broken( {', 'broken()');
    }

    public function test_it_fails_clearly_when_the_output_has_no_trace(): void
    {
        $program = $this->builder->build($this->sumFunction(), 'sumAll([1])');

        $this->expectException(InvalidProgramOutputException::class);

        $this->builder->parseOutput('PHP Fatal error: something went wrong', $program);
    }

    private function trace(string $functionCode, string $callExpression): TracedRun
    {
        $program = $this->builder->build($functionCode, $callExpression);

        return $this->builder->parseOutput($this->runTrustedProgram($program->code), $program);
    }

    /**
     * @return list<int>
     */
    private function lines(TracedRun $run): array
    {
        return array_map(fn (ExecutionStep $step): int => $step->line, $run->trace->steps);
    }

    private function sumFunction(): string
    {
        return <<<'PHP'
            function sumAll(array $numbers): int
            {
                $total = 0;
                foreach ($numbers as $number) {
                    $total += $number;
                }
                return $total;
            }
            PHP;
    }

    private function classifyFunction(): string
    {
        return <<<'PHP'
            function classify(int $number): string
            {
                if ($number > 0) {
                    return 'positive';
                } elseif ($number < 0) {
                    return 'negative';
                } else {
                    return 'zero';
                }
            }
            PHP;
    }
}
