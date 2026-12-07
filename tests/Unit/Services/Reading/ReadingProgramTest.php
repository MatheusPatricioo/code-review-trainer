<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Reading;

use App\Exceptions\InvalidProgramOutputException;
use App\Services\Reading\ReadingProgram;
use PHPUnit\Framework\TestCase;

class ReadingProgramTest extends TestCase
{
    private ReadingProgram $readingProgram;

    protected function setUp(): void
    {
        parent::setUp();

        $this->readingProgram = new ReadingProgram;
    }

    public function test_it_builds_a_program_that_calls_the_function_and_prints_the_result(): void
    {
        $program = $this->readingProgram->build("<?php\nfunction double(int \$number): int { return \$number * 2; }", 'double(4)');

        $this->assertStringStartsWith("<?php\n", $program);
        $this->assertSame(1, substr_count($program, '<?php'));
        $this->assertStringContainsString('$result = double(4);', $program);
    }

    public function test_it_reads_the_value_printed_by_the_program(): void
    {
        $value = $this->readingProgram->parseOutput('{"export":"8","json":"8"}');

        $this->assertSame('8', $value->export);
        $this->assertSame('8', $value->json);
    }

    public function test_it_fails_when_the_program_printed_something_else(): void
    {
        $this->expectException(InvalidProgramOutputException::class);

        $this->readingProgram->parseOutput('hello{"export":"8","json":"8"}');
    }
}
