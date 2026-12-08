<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Progress;

use App\Services\Progress\TrainingStreakCalculator;
use Carbon\CarbonImmutable;
use Tests\TestCase;

class TrainingStreakCalculatorTest extends TestCase
{
    private TrainingStreakCalculator $calculator;

    private CarbonImmutable $today;

    protected function setUp(): void
    {
        parent::setUp();

        $this->calculator = new TrainingStreakCalculator;
        $this->today = CarbonImmutable::parse('2026-12-08 18:00:00');
    }

    public function test_there_is_no_streak_without_training(): void
    {
        $this->assertSame(0, $this->calculator->calculate([], $this->today));
    }

    public function test_training_only_today_is_a_one_day_streak(): void
    {
        $this->assertSame(1, $this->calculator->calculate($this->days(['2026-12-08 09:00']), $this->today));
    }

    public function test_consecutive_days_ending_today_add_up(): void
    {
        $days = $this->days(['2026-12-06 22:00', '2026-12-07 08:00', '2026-12-08 09:00']);

        $this->assertSame(3, $this->calculator->calculate($days, $this->today));
    }

    public function test_several_trainings_on_the_same_day_count_once(): void
    {
        $days = $this->days(['2026-12-08 09:00', '2026-12-08 10:00', '2026-12-07 10:00']);

        $this->assertSame(2, $this->calculator->calculate($days, $this->today));
    }

    public function test_the_streak_is_kept_while_today_is_not_over(): void
    {
        $days = $this->days(['2026-12-06 10:00', '2026-12-07 10:00']);

        $this->assertSame(2, $this->calculator->calculate($days, $this->today));
    }

    public function test_a_missed_day_breaks_the_streak(): void
    {
        $days = $this->days(['2026-12-04 10:00', '2026-12-05 10:00', '2026-12-08 10:00']);

        $this->assertSame(1, $this->calculator->calculate($days, $this->today));
    }

    public function test_the_streak_is_over_when_neither_today_nor_yesterday_had_training(): void
    {
        $this->assertSame(0, $this->calculator->calculate($this->days(['2026-12-06 10:00']), $this->today));
    }

    /**
     * @param  list<string>  $moments
     * @return list<CarbonImmutable>
     */
    private function days(array $moments): array
    {
        return array_map(fn (string $moment): CarbonImmutable => CarbonImmutable::parse($moment), $moments);
    }
}
