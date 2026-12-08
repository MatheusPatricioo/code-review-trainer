<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Reviews;

use App\Services\Reviews\DurationLabel;
use PHPUnit\Framework\TestCase;

class DurationLabelTest extends TestCase
{
    public function test_less_than_a_minute_shows_only_seconds(): void
    {
        $this->assertSame('45 s', DurationLabel::format(45));
    }

    public function test_whole_minutes_show_only_minutes(): void
    {
        $this->assertSame('12 min', DurationLabel::format(720));
    }

    public function test_minutes_and_seconds_show_both(): void
    {
        $this->assertSame('5 min 17 s', DurationLabel::format(317));
    }
}
