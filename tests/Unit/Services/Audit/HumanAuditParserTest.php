<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Audit;

use App\Data\HumanGrade;
use App\Services\Audit\HumanAuditParser;
use Tests\TestCase;

class HumanAuditParserTest extends TestCase
{
    private HumanAuditParser $parser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->parser = new HumanAuditParser;
    }

    public function test_an_empty_text_has_no_grades(): void
    {
        $import = $this->parser->parse('');

        $this->assertSame([[], []], [$import->grades, $import->skippedReviewIds]);
    }

    public function test_each_review_block_gives_its_grade(): void
    {
        $import = $this->parser->parse(<<<'MD'
            <!-- review:12 -->
            ## Review 12
            Some code.
            Nota do auditor: 7.5

            <!-- review:15 -->
            ## Review 15
            Nota do auditor: 4
            MD);

        $this->assertEquals([new HumanGrade(12, 7.5), new HumanGrade(15, 4.0)], $import->grades);
    }

    public function test_a_grade_with_a_decimal_comma_is_read(): void
    {
        $import = $this->parser->parse("<!-- review:3 -->\nNota do auditor: 6,5\n");

        $this->assertEquals([new HumanGrade(3, 6.5)], $import->grades);
    }

    public function test_a_review_left_without_a_grade_is_skipped(): void
    {
        $import = $this->parser->parse("<!-- review:3 -->\nNota do auditor: \n");

        $this->assertSame([[], [3]], [$import->grades, $import->skippedReviewIds]);
    }

    public function test_a_grade_outside_zero_to_ten_is_skipped(): void
    {
        $import = $this->parser->parse("<!-- review:3 -->\nNota do auditor: 11\n");

        $this->assertSame([3], $import->skippedReviewIds);
    }

    public function test_a_grade_that_is_not_a_number_is_skipped(): void
    {
        $import = $this->parser->parse("<!-- review:3 -->\nNota do auditor: boa\n");

        $this->assertSame([3], $import->skippedReviewIds);
    }

    public function test_a_review_block_without_the_grade_line_is_skipped(): void
    {
        $import = $this->parser->parse("<!-- review:3 -->\n## Review 3\n");

        $this->assertSame([3], $import->skippedReviewIds);
    }

    public function test_a_text_with_windows_line_breaks_is_read(): void
    {
        $import = $this->parser->parse("<!-- review:3 -->\r\nNota do auditor: 8\r\n\r\n<!-- review:4 -->\r\nNota do auditor: 6\r\n");

        $this->assertEquals([new HumanGrade(3, 8.0), new HumanGrade(4, 6.0)], $import->grades);
    }
}
