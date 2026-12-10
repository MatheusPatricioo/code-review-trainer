<?php

declare(strict_types=1);

namespace Tests\Unit\Services\RealBugs;

use App\Data\RealBugListEntry;
use App\Services\RealBugs\RealBugListParser;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class RealBugListParserTest extends TestCase
{
    private RealBugListParser $parser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->parser = new RealBugListParser;
    }

    public function test_reads_the_link_the_project_and_the_license_of_each_line(): void
    {
        $entries = $this->parser->parse('https://github.com/advisories/GHSA-aaaa-bbbb-cccc | some/project | MIT', '/lists');

        $this->assertEquals([new RealBugListEntry('https://github.com/advisories/GHSA-aaaa-bbbb-cccc', 'some/project', 'MIT', null)], $entries);
    }

    public function test_a_fourth_column_points_to_the_pasted_fix_next_to_the_list(): void
    {
        $entries = $this->parser->parse('https://github.com/some/project/commit/abc123 | some/project | MIT | pasted/abc123.md', '/lists');

        $this->assertSame('/lists/pasted/abc123.md', $entries[0]->pastedFilePath);
    }

    public function test_blank_lines_and_comments_are_skipped(): void
    {
        $entries = $this->parser->parse("# my curated bugs\n\nhttps://github.com/advisories/GHSA-aaaa-bbbb-cccc | some/project | MIT\n", '/lists');

        $this->assertCount(1, $entries);
    }

    public function test_a_line_without_the_license_is_refused_with_its_number(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Line 2');

        $this->parser->parse("# list\nhttps://github.com/advisories/GHSA-aaaa-bbbb-cccc | some/project", '/lists');
    }

    public function test_a_line_whose_first_column_is_not_a_link_is_refused(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->parser->parse('not a link | some/project | MIT', '/lists');
    }
}
