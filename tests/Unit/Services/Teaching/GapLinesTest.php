<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Teaching;

use App\Services\Teaching\GapLines;
use PHPUnit\Framework\TestCase;

class GapLinesTest extends TestCase
{
    private const string SOLUTION = "<?php\n\nfunction total(array \$items): int\n{\n    \$sum = array_sum(\$items);\n\n    return \$sum;\n}\n";

    private GapLines $gaps;

    protected function setUp(): void
    {
        parent::setUp();

        $this->gaps = new GapLines;
    }

    public function test_key_lines_of_the_solution_have_no_problem(): void
    {
        $this->assertNull($this->gaps->problemWith(self::SOLUTION, [5, 7]));
    }

    public function test_a_line_outside_the_solution_is_a_problem(): void
    {
        $this->assertStringContainsString('line 40', (string) $this->gaps->problemWith(self::SOLUTION, [40]));
    }

    public function test_a_blank_line_is_a_problem(): void
    {
        $this->assertStringContainsString('blank', (string) $this->gaps->problemWith(self::SOLUTION, [6]));
    }

    public function test_the_opening_tag_is_a_problem(): void
    {
        $this->assertNotNull($this->gaps->problemWith(self::SOLUTION, [1]));
    }

    public function test_the_template_hides_only_the_gap_lines_and_keeps_their_indentation(): void
    {
        $template = $this->gaps->template(self::SOLUTION, [5]);

        $this->assertSame(['kind' => 'gap', 'index' => 0, 'indent' => '    '], $template[4]);
        $this->assertSame(['kind' => 'code', 'text' => '    return $sum;'], $template[6]);
    }

    public function test_the_template_never_carries_the_hidden_line(): void
    {
        $this->assertStringNotContainsString('array_sum', (string) json_encode($this->gaps->template(self::SOLUTION, [5])));
    }

    public function test_filling_the_gaps_rebuilds_the_program(): void
    {
        $this->assertSame(
            "<?php\n\nfunction total(array \$items): int\n{\n    \$sum = 0;\n\n    return \$sum;\n}\n",
            $this->gaps->fill(self::SOLUTION, [5], ['$sum = 0;']),
        );
    }

    public function test_a_written_line_without_indentation_gets_the_indentation_of_the_gap(): void
    {
        $this->assertStringContainsString("\n    \$sum = 0;\n", $this->gaps->fill(self::SOLUTION, [5], ['$sum = 0;']));
    }

    public function test_a_written_line_keeps_its_own_indentation(): void
    {
        $this->assertStringContainsString("\n  \$sum = 0;\n", $this->gaps->fill(self::SOLUTION, [5], ['  $sum = 0;']));
    }

    public function test_an_empty_gap_stays_empty(): void
    {
        $this->assertStringContainsString("{\n\n\n    return", $this->gaps->fill(self::SOLUTION, [5], []));
    }

    public function test_the_written_lines_are_read_back_from_a_filled_program(): void
    {
        $this->assertSame(['$sum = 0;'], $this->gaps->writtenLines($this->gaps->fill(self::SOLUTION, [5], ['$sum = 0;']), self::SOLUTION, [5]));
    }

    public function test_a_program_of_another_shape_gives_no_written_lines(): void
    {
        $this->assertSame([''], $this->gaps->writtenLines("<?php\necho 1;\n", self::SOLUTION, [5]));
    }
}
