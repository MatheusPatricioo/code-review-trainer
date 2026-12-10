<?php

declare(strict_types=1);

namespace Tests\Unit\Services\RealBugs;

use App\Services\RealBugs\RealBugDraw;
use PHPUnit\Framework\TestCase;

class RealBugDrawTest extends TestCase
{
    public function test_a_draw_below_the_share_picks_a_real_bug(): void
    {
        $this->assertTrue((new RealBugDraw(share: 0.2, randomFraction: fn (): float => 0.19))->picksRealBug());
    }

    public function test_a_draw_at_or_above_the_share_does_not(): void
    {
        $this->assertFalse((new RealBugDraw(share: 0.2, randomFraction: fn (): float => 0.2))->picksRealBug());
    }

    public function test_a_share_of_zero_never_picks_a_real_bug(): void
    {
        $this->assertFalse((new RealBugDraw(share: 0.0, randomFraction: fn (): float => 0.0))->picksRealBug());
    }
}
