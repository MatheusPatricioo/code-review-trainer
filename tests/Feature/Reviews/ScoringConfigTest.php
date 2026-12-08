<?php

declare(strict_types=1);

namespace Tests\Feature\Reviews;

use App\Enums\Level;
use App\Services\Reviews\ReferenceTimeCalculator;
use App\Services\Reviews\ReviewScoreCalculator;
use App\Services\Reviews\VerdictJudge;
use Tests\TestCase;

class ScoringConfigTest extends TestCase
{
    public function test_the_weights_add_up_to_ten_while_time_is_off(): void
    {
        $this->assertEqualsWithDelta(10.0, array_sum(config('scoring.weights')), 0.001);
        $this->assertSame(0.0, config('scoring.weights.time'));
    }

    public function test_the_calculators_are_built_from_the_config(): void
    {
        $this->assertTrue($this->app->make(ReviewScoreCalculator::class)->passed(7.0));
        $this->assertSame(180, $this->app->make(ReferenceTimeCalculator::class)->seconds('', fileCount: 1, level: Level::Dev1, difficulty: 1));
        $this->assertInstanceOf(VerdictJudge::class, $this->app->make(VerdictJudge::class));
    }
}
