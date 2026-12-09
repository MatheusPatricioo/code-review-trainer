<?php

declare(strict_types=1);

namespace Tests\Unit\Enums;

use App\Enums\LevelChangeReason;
use PHPUnit\Framework\TestCase;

class LevelChangeReasonTest extends TestCase
{
    public function test_a_promotion_is_labeled_in_portuguese(): void
    {
        $this->assertSame('promoção', LevelChangeReason::Promotion->label());
    }

    public function test_a_demotion_is_labeled_in_portuguese(): void
    {
        $this->assertSame('rebaixamento', LevelChangeReason::Demotion->label());
    }

    public function test_a_placement_is_labeled_in_portuguese(): void
    {
        $this->assertSame('nivelamento', LevelChangeReason::Placement->label());
    }
}
