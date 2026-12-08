<?php

declare(strict_types=1);

namespace Tests\Unit\Services\PullRequests;

use App\Services\PullRequests\IssuePresenceDraw;
use PHPUnit\Framework\TestCase;

class IssuePresenceDrawTest extends TestCase
{
    public function test_a_draw_below_the_clean_ratio_gives_a_clean_pull_request(): void
    {
        $draw = new IssuePresenceDraw(cleanRatio: 0.25, randomFraction: fn (): float => 0.2);

        $this->assertFalse($draw->withIssues());
    }

    public function test_a_draw_at_or_above_the_clean_ratio_gives_a_pull_request_with_issues(): void
    {
        $draw = new IssuePresenceDraw(cleanRatio: 0.25, randomFraction: fn (): float => 0.25);

        $this->assertTrue($draw->withIssues());
    }

    public function test_a_ratio_of_zero_always_gives_issues(): void
    {
        $draw = new IssuePresenceDraw(cleanRatio: 0.0, randomFraction: fn (): float => 0.0);

        $this->assertTrue($draw->withIssues());
    }

    public function test_a_ratio_of_one_never_gives_issues(): void
    {
        $draw = new IssuePresenceDraw(cleanRatio: 1.0, randomFraction: fn (): float => 0.999);

        $this->assertFalse($draw->withIssues());
    }

    public function test_the_real_random_source_keeps_the_configured_share_of_clean_pull_requests(): void
    {
        $draw = new IssuePresenceDraw(cleanRatio: 0.3);
        $cleanCount = 0;

        for ($drawNumber = 0; $drawNumber < 2000; $drawNumber++) {
            $cleanCount += $draw->withIssues() ? 0 : 1;
        }

        $this->assertEqualsWithDelta(0.3, $cleanCount / 2000, 0.05);
    }
}
