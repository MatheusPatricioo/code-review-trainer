<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;

class ProgressConfigTest extends TestCase
{
    public function test_the_review_intervals_grow_from_three_to_thirty_days_by_default(): void
    {
        $this->assertSame([3, 7, 14, 30], config('progress.review_intervals_days'));
    }
}
