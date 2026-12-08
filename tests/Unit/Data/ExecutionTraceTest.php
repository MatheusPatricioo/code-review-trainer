<?php

declare(strict_types=1);

namespace Tests\Unit\Data;

use App\Data\ExecutionStep;
use App\Data\ExecutionTrace;
use PHPUnit\Framework\TestCase;

class ExecutionTraceTest extends TestCase
{
    private ExecutionTrace $trace;

    protected function setUp(): void
    {
        parent::setUp();

        // A loop that runs line 4 three times, adding 10 to $total each time, then returns on line 6.
        $this->trace = new ExecutionTrace([
            new ExecutionStep(2, 'sumAll', 1, ['total' => '0']),
            new ExecutionStep(3, 'sumAll', 1, ['total' => '0']),
            new ExecutionStep(4, 'sumAll', 1, ['total' => '10']),
            new ExecutionStep(4, 'sumAll', 1, ['total' => '20']),
            new ExecutionStep(4, 'sumAll', 1, ['total' => '30']),
            new ExecutionStep(6, 'sumAll', 1, ['total' => '30']),
        ], truncated: false);
    }

    public function test_it_counts_how_many_times_a_line_ran(): void
    {
        $this->assertSame(3, $this->trace->timesExecuted(4));
    }

    public function test_a_line_that_never_ran_counts_zero(): void
    {
        $this->assertSame(0, $this->trace->timesExecuted(5));
    }

    public function test_it_gives_the_value_of_a_variable_at_a_given_run_of_a_line(): void
    {
        $this->assertSame('20', $this->trace->valueAt('total', line: 4, occurrence: 2));
    }

    public function test_it_accepts_the_variable_name_with_the_dollar_sign(): void
    {
        $this->assertSame('30', $this->trace->valueAt('$total', line: 4, occurrence: 3));
    }

    public function test_there_is_no_value_for_a_run_that_did_not_happen(): void
    {
        $this->assertNull($this->trace->valueAt('total', line: 4, occurrence: 4));
    }

    public function test_there_is_no_value_for_a_variable_that_did_not_exist(): void
    {
        $this->assertNull($this->trace->valueAt('discount', line: 4, occurrence: 1));
    }

    public function test_it_tells_which_of_the_given_lines_ran(): void
    {
        $this->assertSame([4, 6], $this->trace->executedLinesAmong([4, 5, 6]));
    }

    public function test_it_survives_a_round_trip_to_an_array(): void
    {
        $this->assertEquals($this->trace, ExecutionTrace::fromArray($this->trace->toArray()));
    }

    public function test_it_reads_a_truncated_trace_from_an_array(): void
    {
        $trace = ExecutionTrace::fromArray(['steps' => [], 'truncated' => true]);

        $this->assertTrue($trace->truncated);
    }
}
