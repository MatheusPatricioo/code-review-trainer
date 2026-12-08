<?php

declare(strict_types=1);

namespace Tests\Unit\Services\PullRequests;

use App\Data\LineRange;
use App\Services\PullRequests\LineMatcher;
use PHPUnit\Framework\TestCase;

class LineMatcherTest extends TestCase
{
    private LineMatcher $lineMatcher;

    private LineRange $issueLines;

    protected function setUp(): void
    {
        parent::setUp();

        $this->lineMatcher = new LineMatcher(toleranceInLines: 1);
        $this->issueLines = new LineRange(10, 12);
    }

    public function test_a_line_inside_the_range_matches(): void
    {
        $this->assertTrue($this->lineMatcher->lineMatches(11, $this->issueLines));
    }

    public function test_a_line_just_before_the_range_matches_within_the_tolerance(): void
    {
        $this->assertTrue($this->lineMatcher->lineMatches(9, $this->issueLines));
    }

    public function test_a_line_just_after_the_range_matches_within_the_tolerance(): void
    {
        $this->assertTrue($this->lineMatcher->lineMatches(13, $this->issueLines));
    }

    public function test_a_line_beyond_the_tolerance_does_not_match(): void
    {
        $this->assertFalse($this->lineMatcher->lineMatches(14, $this->issueLines));
    }

    public function test_overlapping_ranges_match(): void
    {
        $this->assertTrue($this->lineMatcher->rangesMatch(new LineRange(12, 20), $this->issueLines));
    }

    public function test_ranges_separated_by_the_tolerance_match(): void
    {
        $this->assertTrue($this->lineMatcher->rangesMatch(new LineRange(13, 15), $this->issueLines));
    }

    public function test_distant_ranges_do_not_match(): void
    {
        $this->assertFalse($this->lineMatcher->rangesMatch(new LineRange(14, 18), $this->issueLines));
    }

    public function test_ranges_sharing_a_line_overlap_exactly(): void
    {
        $this->assertTrue($this->lineMatcher->rangesOverlap(new LineRange(12, 20), $this->issueLines));
    }

    public function test_ranges_only_within_the_tolerance_do_not_overlap_exactly(): void
    {
        $this->assertFalse($this->lineMatcher->rangesOverlap(new LineRange(13, 15), $this->issueLines));
    }

    public function test_a_range_written_backwards_is_normalized(): void
    {
        $range = new LineRange(12, 10);

        $this->assertSame(10, $range->start);
        $this->assertSame(12, $range->end);
    }
}
